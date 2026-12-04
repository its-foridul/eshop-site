<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\ProductPage;
use App\Livewire\Store\TrackOrder;
use App\Models\Bundle;
use App\Models\CheckoutDraft;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Flash sale, coupons, buy-together offers, reviews, back-in-stock requests and unfinished checkouts.
 */
class SalesToolsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array<string, mixed>>|null */
    private ?array $shopRows = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en', 'delivery_charge_inside' => 60]);
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/api/eshop/sales')) {
                return Http::response(['sale_id' => 1, 'invoice_no' => 'B1-INV-000001', 'total' => 0], 201);
            }

            return $this->shopRows === null
                ? Http::response(['message' => 'down'], 500)
                : Http::response(['data' => $this->shopRows]);
        });
    }

    private function checkout(): Testable
    {
        return Livewire::test(Checkout::class)
            ->set('customer_name', 'Rahim')
            ->set('phone', '01711000000')
            ->set('delivery_method', 'delivery')
            ->set('delivery_area', 'inside')
            ->set('address', 'Mirpur 10')
            ->set('payment_method', 'cod');
    }

    public function test_flash_sale_price_runs_only_in_its_time_and_shows_a_countdown(): void
    {
        $product = Product::factory()->create(['shop_name' => 'Fast Charger', 'shop_price' => 500, 'sale_price' => 399, 'sale_ends_at' => now()->addHours(5)]);
        $this->assertTrue($product->isOnSale());
        $this->assertSame(399.0, $product->price());
        $this->assertSame(500.0, $product->oldPrice());

        $this->get(route('product', $product))->assertSee('৳399')->assertSee('Flash sale ends in')->assertSee('countdown(', false);
        $this->get('/')->assertSee('Flash sale')->assertSee('Fast Charger');

        $product->update(['sale_ends_at' => now()->subMinute()]);
        $this->assertFalse($product->fresh()->isOnSale());
        $this->assertSame(500.0, $product->fresh()->price());

        $product->update(['sale_starts_at' => now()->addDay(), 'sale_ends_at' => now()->addDays(2)]);
        $this->assertFalse($product->fresh()->isOnSale());
    }

    public function test_sale_price_is_what_the_order_charges(): void
    {
        $product = Product::factory()->create(['shop_price' => 500, 'sale_price' => 399, 'sale_ends_at' => now()->addHour()]);
        app(Cart::class)->add($product, 2);

        $this->checkout()->call('placeOrder')->assertHasNoErrors();

        $this->assertSame('798.00', Order::query()->sole()->subtotal);
    }

    public function test_coupon_fixed_and_percent_with_cap_and_rules(): void
    {
        $product = Product::factory()->create(['shop_price' => 1000]);
        app(Cart::class)->add($product, 1);

        Coupon::factory()->create(['code' => 'EID50', 'value' => 50]);
        Coupon::factory()->percent(20, 150)->create(['code' => 'TWENTY']);
        Coupon::factory()->create(['code' => 'BIG', 'value' => 100, 'min_order' => 5000]);
        Coupon::factory()->create(['code' => 'OLD', 'value' => 100, 'ends_at' => now()->subDay()]);

        $this->checkout()->set('couponInput', 'nope')->call('applyCoupon')->assertHasErrors('coupon_code');
        $this->checkout()->set('couponInput', 'big')->call('applyCoupon')->assertHasErrors('coupon_code');
        $this->checkout()->set('couponInput', 'OLD')->call('applyCoupon')->assertHasErrors('coupon_code');

        // 20% of 1000 = 200, capped at 150.
        $this->checkout()->set('couponInput', 'twenty')->call('applyCoupon')->assertHasNoErrors()->assertSee('৳910');

        $this->checkout()->set('couponInput', 'eid50')->call('applyCoupon')->call('placeOrder')->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame('EID50', $order->coupon_code);
        $this->assertSame('50.00', $order->discount);
        $this->assertSame('1010.00', $order->total, '1000 - 50 + 60 delivery');
        $this->assertSame(1, Coupon::findByCode('EID50')->used_count);
    }

    public function test_coupon_once_per_customer_and_cancel_gives_the_use_back(): void
    {
        $product = Product::factory()->create(['shop_price' => 300, 'stock' => 10]);
        Coupon::factory()->create(['code' => 'ONCE', 'value' => 30, 'per_phone_limit' => 1]);

        app(Cart::class)->add($product, 1);
        $this->checkout()->set('couponInput', 'ONCE')->call('applyCoupon')->call('placeOrder')->assertHasNoErrors();

        app(Cart::class)->add($product, 1);
        $this->checkout()->set('couponInput', 'ONCE')->call('applyCoupon')->assertHasErrors('coupon_code');

        $this->actingAs(User::factory()->create());
        Livewire::test(OrderShow::class, ['order' => Order::query()->sole()])
            ->call('moveTo', 'cancelled')
            ->call('moveTo', 'cancelled');
        $this->assertSame(0, Coupon::findByCode('ONCE')->used_count);
    }

    public function test_buy_together_offer_discounts_each_full_set_once(): void
    {
        $cover = Product::factory()->create(['shop_name' => 'Cover', 'shop_price' => 300]);
        $glass = Product::factory()->create(['shop_name' => 'Glass', 'shop_price' => 200]);
        $bundle = Bundle::query()->create(['name' => 'Cover + Glass', 'discount' => 50]);
        $bundle->products()->attach([$cover->id, $glass->id]);

        $this->get(route('product', $cover))->assertSee('Buy together and save')->assertSee('৳450');

        // Two covers and one glass = one full set.
        app(Cart::class)->add($cover, 2);
        app(Cart::class)->add($glass, 1);

        $this->checkout()->assertSee('Cover + Glass')->call('placeOrder')->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame('800.00', $order->subtotal);
        $this->assertSame('50.00', $order->discount);
        $this->assertStringContainsString('Cover + Glass', $order->discount_note);
    }

    public function test_add_all_of_an_offer_to_cart(): void
    {
        $cover = Product::factory()->create(['shop_price' => 300]);
        $glass = Product::factory()->create(['shop_price' => 200]);
        $bundle = Bundle::query()->create(['name' => 'Combo', 'discount' => 50]);
        $bundle->products()->attach([$cover->id, $glass->id]);

        Livewire::test(ProductPage::class, ['product' => $cover])->call('addBundle', $bundle->id);

        $this->assertSame([$cover->id => 1, $glass->id => 1], app(Cart::class)->raw());
    }

    public function test_discount_is_sent_to_the_shop_when_delivered(): void
    {
        $product = Product::factory()->create(['shop_price' => 1000]);
        Coupon::factory()->create(['code' => 'EID50', 'value' => 50]);
        app(Cart::class)->add($product, 1);
        $this->checkout()->set('couponInput', 'EID50')->call('applyCoupon')->call('placeOrder');

        $order = Order::query()->sole();
        $order->update(['status' => OrderStatus::Shipped]);
        $this->actingAs(User::factory()->create());
        Livewire::test(OrderShow::class, ['order' => $order])->call('moveTo', 'delivered');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/api/eshop/sales')
            && $request['discount'] == 50
            && str_contains($request['note'], 'EID50'));
    }

    public function test_customer_reviews_a_delivered_order_and_owner_publishes_it(): void
    {
        $product = Product::factory()->create(['shop_name' => 'Earbuds']);
        $order = Order::query()->create([
            'order_no' => 'WEB-000001', 'status' => OrderStatus::Confirmed, 'customer_name' => 'Rahim Uddin', 'phone' => '01711000000',
            'delivery_method' => 'pickup', 'payment_method' => 'cod', 'subtotal' => 100, 'delivery_charge' => 0, 'total' => 100,
        ]);
        $item = $order->items()->create(['product_id' => $product->id, 'shop_product_id' => $product->shop_product_id, 'name' => 'Earbuds', 'unit_price' => 100, 'quantity' => 1, 'line_total' => 100]);

        // Not delivered yet: no review form.
        Livewire::test(TrackOrder::class)->set('orderNo', 'WEB-000001')->set('phone', '01711000000')->call('find')
            ->assertDontSee('Write a review');

        $order->update(['status' => OrderStatus::Delivered]);

        Livewire::test(TrackOrder::class)->set('orderNo', 'WEB-000001')->set('phone', '01711000000')->call('find')
            ->assertSee('Write a review')
            ->call('startReview', $item->id)
            ->set('reviewRating', 4)
            ->set('reviewComment', 'Good sound')
            ->call('submitReview')
            ->assertHasNoErrors();

        $review = Review::query()->sole();
        $this->assertFalse($review->is_approved, 'Waits for the owner by default.');
        $this->get(route('product', $product))->assertDontSee('Good sound');

        $review->update(['is_approved' => true]);
        $this->get(route('product', $product))->assertSee('Good sound')->assertSee('Rahim U.')->assertSee('Bought it');
    }

    public function test_back_in_stock_request_is_marked_when_stock_returns(): void
    {
        $product = Product::factory()->create(['shop_product_id' => 77, 'stock' => 0]);

        Livewire::test(ProductPage::class, ['product' => $product])
            ->set('alertPhone', '01811000000')
            ->call('requestStockAlert')
            ->assertHasNoErrors()
            ->assertSee('We will tell you');

        $alert = StockAlert::query()->sole();
        $this->assertNull($alert->back_in_stock_at);

        $this->shopRows = [['id' => 77, 'sku' => 'P77', 'name' => 'Cable', 'category' => null, 'brand' => null, 'compatible_models' => null, 'warranty_days' => null, 'unit' => 'Piece', 'price' => 150, 'stock' => 5, 'image_url' => null]];
        $this->artisan('shop:sync')->assertSuccessful();

        $this->assertNotNull($alert->fresh()->back_in_stock_at);
    }

    public function test_unfinished_checkout_is_kept_and_linked_when_ordered(): void
    {
        $product = Product::factory()->create(['shop_name' => 'Cable', 'shop_price' => 150]);
        app(Cart::class)->add($product, 2);

        $page = Livewire::test(Checkout::class)->set('customer_name', 'Karim')->set('phone', '01911000000');

        $draft = CheckoutDraft::query()->sole();
        $this->assertSame('01911000000', $draft->phone);
        $this->assertSame('300.00', $draft->subtotal);
        $this->assertNull($draft->order_id);

        $page->set('delivery_method', 'pickup')->set('payment_method', 'cod')->call('placeOrder')->assertHasNoErrors();
        $this->assertSame(Order::query()->sole()->id, $draft->fresh()->order_id);
    }

    public function test_offer_and_follow_up_pages_open(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['coupons', 'bundles', 'reviews', 'testimonials'] as $tab) {
            $this->get(route('admin.offers', ['tab' => $tab]))->assertOk();
        }

        $this->get(route('admin.follow-ups'))->assertOk();
        $this->get(route('admin.follow-ups', ['tab' => 'stock']))->assertOk();

        $staff = User::factory()->staff(['orders'])->create();
        $this->actingAs($staff)->get(route('admin.offers'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.follow-ups'))->assertOk();
    }
}
