<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Store\CartPage;
use App\Livewire\Store\Catalog;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\Home;
use App\Livewire\Store\ProductPage;
use App\Livewire\Store\TrackOrder;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en', 'bkash_number' => '01700000000']);

        // The shop software is "offline" unless a test sets $shopRows: last known data is used.
        Http::fake(fn () => $this->shopRows === null
            ? Http::response(['message' => 'down'], 500)
            : Http::response(['data' => $this->shopRows]));
    }

    /** @var list<array<string, mixed>>|null */
    private ?array $shopRows = null;

    public function test_home_and_catalog_show_only_visible_products(): void
    {
        Product::factory()->create(['shop_name' => 'Type-C Cable']);
        Product::factory()->create(['shop_name' => 'Hidden Item', 'is_visible' => false]);
        Product::factory()->create(['shop_name' => 'Gone From Shop', 'in_shop' => false]);

        $this->get('/')->assertOk()->assertSee('Type-C Cable')->assertDontSee('Hidden Item')->assertDontSee('Gone From Shop');

        Livewire::test(Catalog::class)->set('search', 'cable')->assertSee('Type-C Cable');
        Livewire::test(Catalog::class)->set('search', 'nothing-like-this')->assertSee('No products found.');
    }

    public function test_website_name_and_online_price_are_used(): void
    {
        $product = Product::factory()->create(['shop_name' => 'CBL-TC', 'name' => 'Fast Charging Cable', 'shop_price' => 150, 'online_price' => 130]);

        $this->get(route('product', $product))
            ->assertOk()
            ->assertSee('Fast Charging Cable')
            ->assertSee('৳130')
            ->assertDontSee('৳150');
    }

    public function test_hidden_product_page_is_not_found(): void
    {
        $product = Product::factory()->create(['is_visible' => false]);

        $this->get(route('product', $product))->assertNotFound();
    }

    public function test_cannot_add_more_than_stock(): void
    {
        $product = Product::factory()->create(['stock' => 2]);

        Livewire::test(Home::class)->call('addToCart', $product->id, 5)->assertDispatched('cart-updated');
        $this->assertSame(2, app(Cart::class)->count());

        Livewire::test(Home::class)->call('addToCart', $product->id)->assertNotDispatched('cart-updated');
        $this->assertSame(2, app(Cart::class)->count());
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = Product::factory()->create(['stock' => 0]);

        Livewire::test(ProductPage::class, ['product' => $product])->call('add')->assertNotDispatched('cart-updated');
        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_cash_on_delivery_order_is_placed(): void
    {
        $product = Product::factory()->create(['shop_name' => 'Cable', 'shop_price' => 150, 'stock' => 10]);
        app(Cart::class)->add($product, 2);

        Livewire::test(Checkout::class)
            ->set('customer_name', 'Rahim')
            ->set('phone', '+880 1711-000000')
            ->set('delivery_method', 'delivery')
            ->set('delivery_area', 'outside')
            ->set('address', 'Agrabad, Chattogram')
            ->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertRedirect(route('order.placed', 'WEB-000001'));

        $order = Order::query()->with('items')->sole();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('01711000000', $order->phone);
        $this->assertSame('300.00', $order->subtotal);
        $this->assertSame('120.00', $order->delivery_charge);
        $this->assertSame('420.00', $order->total);
        $this->assertSame($product->shop_product_id, $order->items->sole()->shop_product_id);
        $this->assertTrue(app(Cart::class)->isEmpty());

        $this->get(route('order.placed', 'WEB-000001'))->assertOk()->assertSee('WEB-000001');
    }

    public function test_pickup_has_no_delivery_charge_and_needs_no_address(): void
    {
        $product = Product::factory()->create(['shop_price' => 100]);
        app(Cart::class)->add($product);

        Livewire::test(Checkout::class)
            ->set('customer_name', 'Karim')
            ->set('phone', '01811000000')
            ->set('delivery_method', 'pickup')
            ->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame('0.00', $order->delivery_charge);
        $this->assertNull($order->address);
    }

    public function test_bkash_needs_trxid_and_sender_number(): void
    {
        $product = Product::factory()->create();
        app(Cart::class)->add($product);

        Livewire::test(Checkout::class)
            ->set('customer_name', 'Rahim')
            ->set('phone', '01711000000')
            ->set('delivery_method', 'pickup')
            ->set('payment_method', 'bkash')
            ->call('placeOrder')
            ->assertHasErrors(['transaction_ref', 'payer_number']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_bad_phone_number_is_rejected(): void
    {
        app(Cart::class)->add(Product::factory()->create());

        Livewire::test(Checkout::class)
            ->set('customer_name', 'Rahim')
            ->set('phone', '12345')
            ->set('delivery_method', 'pickup')
            ->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasErrors('phone');
    }

    public function test_checkout_uses_fresh_stock_from_the_shop(): void
    {
        $product = Product::factory()->create(['shop_product_id' => 55, 'stock' => 10]);
        app(Cart::class)->add($product, 3);

        // Meanwhile 8 were sold in the shop: only 2 left.
        $this->shopRows = [[
            'id' => 55, 'sku' => 'P55', 'name' => 'Cable', 'category' => null, 'brand' => null,
            'compatible_models' => null, 'warranty_days' => null, 'unit' => 'Piece',
            'price' => 150, 'stock' => 2, 'image_url' => null,
        ]];

        Livewire::test(Checkout::class)
            ->set('customer_name', 'Rahim')
            ->set('phone', '01711000000')
            ->set('delivery_method', 'pickup')
            ->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasErrors('cart');

        $this->assertSame('2.000', $product->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_cart_quantity_cannot_go_over_stock(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        app(Cart::class)->add($product);

        Livewire::test(CartPage::class)->call('setQuantity', $product->id, 10);

        $this->assertSame(3, app(Cart::class)->count());
    }

    public function test_order_tracking_needs_matching_phone(): void
    {
        $order = Order::query()->create([
            'order_no' => 'WEB-000007', 'status' => OrderStatus::Confirmed, 'customer_name' => 'Rahim', 'phone' => '01711000000',
            'delivery_method' => 'delivery', 'payment_method' => 'cod', 'subtotal' => 100, 'delivery_charge' => 60, 'total' => 160,
        ]);

        Livewire::test(TrackOrder::class)->set('orderNo', '7')->set('phone', '01711000000')->call('find')
            ->assertSee('WEB-000007')->assertSee('Confirmed');

        Livewire::test(TrackOrder::class)->set('orderNo', 'WEB-000007')->set('phone', '01999999999')->call('find')
            ->assertSee('No order found');

        $this->assertNotNull($order);
    }

    public function test_bangla_is_the_default_language(): void
    {
        app(Settings::class)->save(['default_locale' => 'bn']);
        Product::factory()->create(['stock' => 5]);

        $this->get('/')->assertOk()->assertSee('কার্টে যোগ করুন')->assertSee('৳১৫০');
    }
}
