<?php

namespace Tests\Feature;

use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\ProductVariants;
use App\Livewire\Store\Catalog;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\ProductPage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Products with choices (colour, RAM/storage…): set up in admin, picked by the customer,
 * kept through cart and order, and sold from the right shop product.
 */
class ProductVariantsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array<string, mixed>> shop rows by id */
    private array $shop = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en', 'delivery_charge_inside' => 60]);
        $this->shop = [
            100 => $this->row(100, 'iPhone 17 Pro Black 256GB', 150000, 3),
            101 => $this->row(101, 'iPhone 17 Pro Black 512GB', 175000, 0),
            102 => $this->row(102, 'iPhone 17 Pro Silver 256GB', 152000, 2),
        ];

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/api/eshop/sales')) {
                return Http::response(['sale_id' => 1, 'invoice_no' => 'B1-INV-000001', 'total' => 0], 201);
            }

            if (str_contains($request->url(), '/products/lookup')) {
                $ids = array_map('intval', explode(',', (string) $request['ids']));

                return Http::response(['data' => array_values(array_intersect_key($this->shop, array_flip($ids)))]);
            }

            return Http::response(['data' => array_values($this->shop), 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => count($this->shop)]]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $id, string $name, float $price, float $stock): array
    {
        return ['id' => $id, 'sku' => 'P'.$id, 'name' => $name, 'category' => null, 'brand' => 'Apple', 'compatible_models' => null, 'warranty_days' => 365, 'unit' => 'Piece', 'price' => $price, 'stock' => $stock, 'image_url' => null];
    }

    /**
     * iPhone with three choices, each linked to its own shop product.
     */
    private function iphone(): Product
    {
        $product = Product::factory()->create(['shop_product_id' => 100, 'shop_name' => 'iPhone 17 Pro', 'shop_price' => 150000, 'stock' => 3, 'option_names' => ['Colour', 'Storage']]);
        $product->update(['shop_stock' => 3]);
        ProductVariant::factory()->for($product)->linked(100, 150000, 3)->create(['values' => ['Black', '256GB'], 'swatch' => '#111111', 'sort_order' => 0]);
        ProductVariant::factory()->for($product)->linked(101, 175000, 0)->create(['values' => ['Black', '512GB'], 'swatch' => '#111111', 'sort_order' => 1]);
        ProductVariant::factory()->for($product)->linked(102, 152000, 2)->create(['values' => ['Silver', '256GB'], 'swatch' => '#d1d5db', 'sort_order' => 2]);
        $product->fresh()->recalculateStock();

        return $product->fresh();
    }

    public function test_owner_makes_choices_that_share_the_main_stock(): void
    {
        // Shop product 100: ৳150,000, 3 in stock.
        $product = Product::factory()->create(['shop_product_id' => 100, 'shop_price' => 150000, 'stock' => 3]);
        $this->actingAs(User::factory()->create());

        Livewire::test(ProductVariants::class, ['product' => $product])
            ->set('optionNames.0', 'Colour')
            ->set('generate.0', 'Black, Blue')
            ->call('generateRows')
            ->assertCount('rows', 2)
            ->set('rows.1.extra_price', '200')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh()->load('variants');
        $this->assertSame(['Colour'], $product->option_names);
        $this->assertSame([['Black'], ['Blue']], $product->variants->pluck('values')->all());
        $blue = $product->activeVariants()->last();
        $this->assertSame(150200.0, $blue->price(), 'Not linked: main price plus the extra.');
        $this->assertSame(3, $blue->maxQuantity(), 'Not linked: the main product’s stock.');
        $this->assertSame(3.0, (float) $product->stock, 'Shared stock is counted once.');
    }

    public function test_choice_rows_need_every_value_and_no_twins(): void
    {
        $product = Product::factory()->create(['shop_product_id' => 100]);
        $this->actingAs(User::factory()->create());

        Livewire::test(ProductVariants::class, ['product' => $product])
            ->set('optionNames.0', 'Colour')
            ->call('addRow')
            ->call('save')
            ->assertHasErrors('rows.0.values.0')
            ->set('rows.0.values.0', 'Black')
            ->call('addRow')
            ->set('rows.1.values.0', 'black')
            ->call('save')
            ->assertHasErrors('rows.1.values.0');

        $this->assertSame(0, ProductVariant::query()->count());
    }

    public function test_a_choice_is_linked_to_its_own_shop_product(): void
    {
        $product = Product::factory()->create(['shop_product_id' => 100, 'stock' => 3]);
        $this->actingAs(User::factory()->create());

        Livewire::test(ProductVariants::class, ['product' => $product])
            ->set('optionNames.0', 'Colour')
            ->set('generate.0', 'Black, Silver')
            ->call('generateRows')
            ->call('openLink', 1)
            ->set('linkSearch', 'silver')
            ->assertSee('iPhone 17 Pro Silver 256GB')
            ->call('pickShopProduct', 102)
            ->call('save')
            ->assertHasNoErrors();

        $silver = $product->fresh()->activeVariants()->last();
        $this->assertSame(102, $silver->shopProductId());
        $this->assertSame(152000.0, $silver->price());
        $this->assertSame(2, $silver->maxQuantity());
        $this->assertSame(5.0, (float) $product->fresh()->stock, 'Main 3 + linked 2.');
    }

    public function test_customer_picks_a_choice_and_the_order_sells_that_shop_product(): void
    {
        $product = $this->iphone();

        Livewire::test(Catalog::class)->assertSee('Choose options');

        $page = Livewire::test(ProductPage::class, ['product' => $product])
            ->assertSee('Colour')
            ->assertSee('Silver')
            ->assertSee('৳150,000')
            ->assertSet('choice', ['Black', '256GB']);

        // Silver only comes in 256GB; picking it moves to that choice.
        $page->call('choose', 0, 1)->assertSet('choice', ['Silver', '256GB'])->assertSee('৳152,000');
        // Black 512GB is out of stock.
        $page->call('choose', 0, 0)->call('choose', 1, 1)->assertSet('choice', ['Black', '512GB'])->assertSee('Out of stock');

        $page->call('choose', 1, 0)->set('quantity', 2)->call('add');
        $page->call('choose', 0, 1)->set('quantity', 1)->call('add');

        $this->assertSame(3, app(Cart::class)->count());
        $this->assertSame(['Black · 256GB', 'Silver · 256GB'], app(Cart::class)->lines()->map(fn ($line) => $line['variant']->label())->all());

        Livewire::test(Checkout::class)
            ->assertSee('Black · 256GB')
            ->set('customer_name', 'Rahim')->set('phone', '01711000000')->set('delivery_method', 'delivery')
            ->set('delivery_area', 'inside')->set('address', 'Mirpur')->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->with('items')->sole();
        $this->assertSame([[100, 2, 'Black · 256GB'], [102, 1, 'Silver · 256GB']], $order->items->map(fn ($item) => [$item->shop_product_id, $item->quantity, $item->variant_label])->all());
        $this->assertSame(452060.0, (float) $order->total);
        $this->assertStringContainsString('(Black · 256GB)', $order->items->first()->name);

        $this->actingAs(User::factory()->create());
        foreach (['confirmed', 'packed', 'shipped', 'delivered'] as $step) {
            Livewire::test(OrderShow::class, ['order' => $order->fresh()])->call('moveTo', $step);
        }

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/api/eshop/sales')
            && collect($request['items'])->pluck('product_id')->map(fn ($id) => (int) $id)->sort()->values()->all() === [100, 102]);
    }

    public function test_choices_sharing_one_stock_cannot_be_ordered_past_it(): void
    {
        $product = Product::factory()->create(['shop_product_id' => 100, 'shop_price' => 1000, 'stock' => 3, 'option_names' => ['Colour']]);
        $black = ProductVariant::factory()->for($product)->create(['values' => ['Black']]);
        $blue = ProductVariant::factory()->for($product)->create(['values' => ['Blue']]);
        $product->fresh()->recalculateStock();
        $product->refresh();

        $cart = app(Cart::class);
        $cart->add($product, 2, $black);
        $cart->add($product, 2, $blue);

        Livewire::test(Checkout::class)
            ->set('customer_name', 'Rahim')->set('phone', '01711000000')->set('delivery_method', 'delivery')
            ->set('delivery_area', 'inside')->set('address', 'Mirpur')->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasErrors('cart');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_shop_sync_updates_each_linked_choice(): void
    {
        $product = $this->iphone();
        $this->shop[101]['stock'] = 4;
        $this->shop[102]['price'] = 149000;

        $this->artisan('shop:sync')->assertSuccessful();

        $product->refresh()->load('variants');
        $this->assertSame(4, $product->activeVariants()->firstWhere('shop_product_id', 101)->maxQuantity());
        $this->assertSame(149000.0, $product->activeVariants()->firstWhere('shop_product_id', 102)->price());
        $this->assertSame(9.0, (float) $product->stock);
    }

    public function test_adding_from_a_card_without_a_choice_opens_the_product_page(): void
    {
        $product = $this->iphone();

        Livewire::test(Catalog::class)->call('addToCart', $product->id)->assertRedirect(route('product', $product));

        $this->assertTrue(app(Cart::class)->isEmpty());
    }
}
