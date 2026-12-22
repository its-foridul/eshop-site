<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductSpecs;
use App\Livewire\Admin\ProductVariants;
use App\Livewire\Store\Catalog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSpec;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Shop filters: the admin writes product details (RAM, display…), customers tick them,
 * together with brands, stock and a price range.
 */
class ProductFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->save(['default_locale' => 'en']);
        // The shop software is offline: the last known stock and price stay.
        Http::fake(['*' => Http::response([], 503)]);
    }

    private function phone(string $name, array $specs, array $attributes = []): Product
    {
        $product = Product::factory()->create(['shop_name' => $name] + $attributes);

        foreach ($specs as $position => [$detail, $value]) {
            ProductSpec::factory()->for($product)->create(['name' => $detail, 'value' => $value, 'sort_order' => $position]);
        }

        return $product;
    }

    public function test_admin_saves_details_that_show_on_the_product_page(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();

        Livewire::test(ProductSpecs::class, ['product' => $product])
            ->set('rows.0.name', 'RAM')
            ->set('rows.0.value', '8GB')
            ->call('addRow')
            ->set('rows.1.name', 'Display')
            ->set('rows.1.value', 'AMOLED')
            ->call('addRow')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([['RAM', '8GB'], ['Display', 'AMOLED']], $product->specs()->get()->map(fn ($spec) => [$spec->name, $spec->value])->all());
        $this->get(route('product', $product))->assertOk()->assertSeeInOrder(['RAM', '8GB', 'Display', 'AMOLED']);
    }

    public function test_a_detail_needs_both_name_and_value(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();

        Livewire::test(ProductSpecs::class, ['product' => $product])
            ->set('rows.0.name', 'RAM')
            ->call('save')
            ->assertHasErrors('rows.0.value');

        $this->assertSame(0, ProductSpec::query()->count());
    }

    public function test_names_used_in_the_category_are_offered(): void
    {
        $this->actingAs(User::factory()->create());
        $category = Category::factory()->create();
        $this->phone('Old phone', [['RAM', '4GB'], ['Chipset', 'Helio G81']], ['site_category_id' => $category->id]);
        $product = Product::factory()->create(['site_category_id' => $category->id]);

        Livewire::test(ProductSpecs::class, ['product' => $product])
            ->call('useCategoryNames')
            ->assertSet('rows', [['name' => 'RAM', 'value' => ''], ['name' => 'Chipset', 'value' => '']]);
    }

    public function test_ticked_details_filter_the_list(): void
    {
        $this->phone('Phone A', [['RAM', '8GB'], ['Display', 'AMOLED']]);
        $this->phone('Phone B', [['RAM', '8GB'], ['Display', 'IPS']]);
        $this->phone('Phone C', [['RAM', '4GB'], ['Display', 'AMOLED']]);

        $list = Livewire::test(Catalog::class)->assertSee(['8GB', '4GB', 'AMOLED', 'IPS']);

        // Same detail: either value. Different details: both must match.
        $list->set('spec', ['RAM::8GB'])->assertSee(['Phone A', 'Phone B'])->assertDontSee('Phone C');
        $list->set('spec', ['RAM::8GB', 'RAM::4GB'])->assertSee(['Phone A', 'Phone B', 'Phone C']);
        $list->set('spec', ['RAM::8GB', 'Display::AMOLED'])->assertSee('Phone A')->assertDontSee(['Phone B', 'Phone C']);
        $list->call('removeSpec', 'Display::AMOLED')->assertSet('spec', ['RAM::8GB'])->assertSee('Phone B');
    }

    public function test_brands_stock_and_price_filter_together(): void
    {
        Product::factory()->create(['shop_name' => 'Anker Cheap', 'brand' => 'Anker', 'shop_price' => 500]);
        Product::factory()->create(['shop_name' => 'Anker Dear', 'brand' => 'Anker', 'shop_price' => 5000]);
        Product::factory()->create(['shop_name' => 'Baseus Empty', 'brand' => 'Baseus', 'shop_price' => 800, 'stock' => 0]);
        Product::factory()->create(['shop_name' => 'Ugreen Cable', 'brand' => 'Ugreen', 'shop_price' => 700]);

        Livewire::test(Catalog::class)
            ->set('brands', ['Anker', 'Baseus'])
            ->assertSee(['Anker Cheap', 'Anker Dear', 'Baseus Empty'])->assertDontSee('Ugreen Cable')
            ->set('inStock', true)
            ->assertDontSee('Baseus Empty')
            ->set('maxPrice', '1000')
            ->assertSee('Anker Cheap')->assertDontSee('Anker Dear')
            ->call('clearFilters')
            ->assertSee(['Anker Dear', 'Baseus Empty', 'Ugreen Cable']);
    }

    public function test_filters_only_offer_what_the_category_has(): void
    {
        $phones = Category::factory()->create();
        $cables = Category::factory()->create();
        $this->phone('Phone A', [['RAM', '8GB']], ['site_category_id' => $phones->id, 'brand' => 'Xiaomi', 'shop_price' => 15000]);
        $this->phone('Cable A', [['Length', '1m']], ['site_category_id' => $cables->id, 'brand' => 'Anker', 'shop_price' => 300]);

        Livewire::test(Catalog::class, ['category' => $phones])
            ->assertSee(['RAM', '8GB', 'Xiaomi'])
            ->assertDontSee(['Length', 'Anker'])
            ->assertViewHas('priceBounds', ['min' => 15000, 'max' => 15000]);
    }

    public function test_choices_become_filters_by_themselves(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['shop_name' => 'Phone With Colours']);
        Product::factory()->create(['shop_name' => 'Other Phone']);

        Livewire::test(ProductVariants::class, ['product' => $product])
            ->set('optionNames.0', 'Colour')
            ->set('generate.0', 'Black, Blue')
            ->call('generateRows')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['Black', 'Blue'], $product->specs()->where('source', ProductSpec::SOURCE_VARIANT)->pluck('value')->all());

        Livewire::test(Catalog::class)
            ->set('spec', ['Colour::Blue'])
            ->assertSee('Phone With Colours')
            ->assertDontSee('Other Phone');
    }
}
