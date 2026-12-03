<?php

namespace Tests\Feature;

use App\Livewire\Admin\CategoryIndex;
use App\Livewire\Store\Catalog;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\Home;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en']);
        Http::fake(['shop.test/*' => Http::response(['message' => 'down'], 500)]);
    }

    public function test_admin_makes_main_and_sub_categories(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CategoryIndex::class)
            ->call('create')
            ->set('name', 'Chargers')
            ->set('name_bn', 'চার্জার')
            ->call('save')
            ->assertHasNoErrors();

        $chargers = Category::query()->sole();
        $this->assertNull($chargers->parent_id);
        $this->assertSame('chargers', $chargers->slug);

        Livewire::test(CategoryIndex::class)
            ->call('create', $chargers->id)
            ->set('name', 'Fast Chargers')
            ->call('save')
            ->assertHasNoErrors();

        $fast = Category::query()->where('name', 'Fast Chargers')->sole();
        $this->assertSame($chargers->id, $fast->parent_id);

        // Only two levels: a sub-category cannot be a parent, and a parent cannot become a sub-category.
        Livewire::test(CategoryIndex::class)
            ->call('create', $fast->id)
            ->set('name', 'Too deep')
            ->call('save')
            ->assertHasErrors('parent_id');

        $other = Category::factory()->create();
        Livewire::test(CategoryIndex::class)
            ->call('edit', $chargers->id)
            ->set('parent_id', $other->id)
            ->call('save')
            ->assertHasErrors('parent_id');
    }

    public function test_category_with_sub_categories_cannot_be_deleted_and_products_keep_living(): void
    {
        $this->actingAs(User::factory()->create());
        $main = Category::factory()->create();
        $sub = Category::factory()->childOf($main)->create();
        $product = Product::factory()->create(['site_category_id' => $sub->id]);

        Livewire::test(CategoryIndex::class)->call('confirmDelete', $main->id)->call('delete')->assertHasErrors('delete');
        $this->assertModelExists($main);

        Livewire::test(CategoryIndex::class)->call('confirmDelete', $sub->id)->call('delete')->assertHasNoErrors();
        $this->assertModelMissing($sub);
        $this->assertNull($product->fresh()->site_category_id);
    }

    public function test_category_page_shows_its_own_and_sub_category_products(): void
    {
        $chargers = Category::factory()->create(['name' => 'Chargers']);
        $fast = Category::factory()->childOf($chargers)->create(['name' => 'Fast Chargers']);
        $cables = Category::factory()->create(['name' => 'Cables']);

        Product::factory()->create(['shop_name' => 'Wall Charger 10W', 'site_category_id' => $chargers->id]);
        Product::factory()->create(['shop_name' => 'Super Charger 65W', 'site_category_id' => $fast->id]);
        Product::factory()->create(['shop_name' => 'USB Cable', 'site_category_id' => $cables->id]);

        $this->get(route('category', $chargers))
            ->assertOk()
            ->assertSee('Wall Charger 10W')
            ->assertSee('Super Charger 65W')
            ->assertDontSee('USB Cable');

        $this->get(route('category', $fast))
            ->assertOk()
            ->assertSee('Super Charger 65W')
            ->assertDontSee('Wall Charger 10W');

        // The sidebar and the top menu list the categories.
        $this->get('/')->assertSee('Chargers')->assertSee('Fast Chargers')->assertSee('Cables');
    }

    public function test_hidden_category_page_is_not_found(): void
    {
        $hidden = Category::factory()->create(['is_visible' => false]);

        $this->get(route('category', $hidden))->assertNotFound();
    }

    public function test_price_filter_and_sort(): void
    {
        Product::factory()->create(['shop_name' => 'Cheap Cable', 'shop_price' => 100]);
        Product::factory()->create(['shop_name' => 'Mid Cable', 'shop_price' => 300, 'online_price' => 250]);
        Product::factory()->create(['shop_name' => 'Big Charger', 'shop_price' => 900]);

        Livewire::test(Catalog::class)
            ->set('minPrice', '200')
            ->set('maxPrice', '500')
            ->assertSee('Mid Cable')
            ->assertDontSee('Cheap Cable')
            ->assertDontSee('Big Charger');

        Livewire::test(Catalog::class)
            ->set('sort', 'price_high')
            ->assertSeeInOrder(['Big Charger', 'Mid Cable', 'Cheap Cable']);
    }

    public function test_buy_now_goes_to_checkout_where_quantity_can_change(): void
    {
        $product = Product::factory()->create(['shop_name' => 'Cable', 'stock' => 3, 'shop_price' => 150]);

        Livewire::test(Home::class)->call('buyNow', $product->id)->assertRedirect(route('checkout'));
        $this->assertSame(1, app(Cart::class)->count());

        $checkout = Livewire::test(Checkout::class)
            ->call('setQuantity', $product->id, 2)
            ->assertSee('৳300');
        $this->assertSame(2, app(Cart::class)->count());

        $checkout->call('setQuantity', $product->id, 10);
        $this->assertSame(3, app(Cart::class)->count(), 'Never more than the stock.');

        $checkout->call('remove', $product->id)->assertRedirect(route('cart'));
        $this->assertTrue(app(Cart::class)->isEmpty());
    }
}
