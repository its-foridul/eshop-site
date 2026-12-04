<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductEdit;
use App\Livewire\Store\Catalog;
use App\Livewire\Store\QuickView;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Phone model search, brands, recently viewed, quick view, WhatsApp order, share tags and Pixel.
 */
class ShoppingHelpersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en']);
        Http::fake(['shop.test/*' => Http::response(['message' => 'down'], 500)]);
    }

    public function test_phone_model_search_finds_shop_and_website_models_ignoring_spaces_and_case(): void
    {
        Product::factory()->create(['shop_name' => 'Silicone Cover', 'compatible_models' => 'Redmi Note 13, Redmi Note 13 Pro']);
        Product::factory()->create(['shop_name' => 'Glass Protector', 'extra_models' => 'redmi note13']);
        Product::factory()->create(['shop_name' => 'iPhone Cover', 'compatible_models' => 'iPhone 15']);

        Livewire::test(Catalog::class)
            ->set('model', 'Redmi Note13')
            ->assertSee('Silicone Cover')
            ->assertSee('Glass Protector')
            ->assertDontSee('iPhone Cover')
            ->assertSee('For Redmi Note13');

        $this->get(route('shop', ['model' => 'iphone 15']))->assertOk()->assertSee('iPhone Cover')->assertDontSee('Silicone Cover');

        $this->assertEqualsCanonicalizing(['iPhone 15', 'Redmi Note 13', 'Redmi Note 13 Pro', 'redmi note13'], Product::knownModels());
    }

    public function test_extra_models_are_saved_from_product_edit(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['site_category_id' => Category::factory()->create()->id]);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->set('extra_models', 'Galaxy A15, Galaxy A25')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['Galaxy A15', 'Galaxy A25'], $product->fresh()->fitsModels());
    }

    public function test_brands_come_from_products_and_filter_the_list(): void
    {
        Product::factory()->create(['shop_name' => 'Anker Charger', 'brand' => 'Anker']);
        Product::factory()->create(['shop_name' => 'Baseus Cable', 'brand' => 'Baseus']);

        Brand::syncFromProducts();
        Brand::syncFromProducts();

        $this->assertSame(['Anker', 'Baseus'], Brand::query()->orderBy('name')->pluck('name')->all());

        $this->get(route('shop', ['brand' => 'anker']))->assertOk()->assertSee('Anker Charger')->assertDontSee('Baseus Cable');

        // Brand row on the home page (section added by the migration).
        $this->get('/')->assertSee(route('shop', ['brand' => 'baseus']), false);
    }

    public function test_recently_viewed_products_show_newest_first(): void
    {
        $first = Product::factory()->create(['shop_name' => 'First Viewed']);
        $second = Product::factory()->create(['shop_name' => 'Second Viewed']);

        $this->get(route('product', $first))->assertOk();
        $this->get(route('product', $second))->assertOk()->assertSee('Recently viewed')->assertSee('First Viewed');

        $this->get('/')->assertSeeInOrder(['Recently viewed', 'Second Viewed', 'First Viewed']);
    }

    public function test_quick_view_opens_and_buys_with_quantity(): void
    {
        $product = Product::factory()->create(['shop_name' => 'Fast Charger', 'stock' => 5, 'shop_price' => 450]);

        Livewire::test(QuickView::class)
            ->dispatch('quick-view', id: $product->id)
            ->assertSee('Fast Charger')
            ->assertSee('৳450')
            ->call('changeQuantity', 1, 5)
            ->call('buyThis')
            ->assertRedirect(route('checkout'));

        $this->assertSame(2, app(Cart::class)->count());
    }

    public function test_product_page_has_whatsapp_order_share_tags_and_pixel(): void
    {
        app(Settings::class)->save(['whatsapp' => '01711000000', 'fb_pixel_id' => '123456789012345']);
        $product = Product::factory()->create(['shop_name' => 'Type-C Cable', 'shop_price' => 250]);

        $this->get(route('product', $product))
            ->assertOk()
            ->assertSee('https://wa.me/8801711000000?text=', false)
            ->assertSee('<meta property="og:title" content="Type-C Cable', false)
            ->assertSee('<meta property="product:price:amount" content="250.00">', false)
            ->assertSee("fbq('init', '123456789012345')", false)
            ->assertSee("fbq('track', 'ViewContent'", false);
    }

    public function test_pixel_is_off_without_an_id(): void
    {
        $this->get('/')->assertOk()->assertDontSee('fbevents.js');
    }
}
