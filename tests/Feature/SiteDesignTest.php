<?php

namespace Tests\Feature;

use App\Enums\BannerPosition;
use App\Enums\HomeSectionType;
use App\Livewire\Admin\CategoryIndex;
use App\Livewire\Admin\SiteDesign;
use App\Models\Banner;
use App\Models\Category;
use App\Models\HomeSection;
use App\Models\Product;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\SampleContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Livewire\Livewire;
use Tests\TestCase;

class SiteDesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en']);
        Http::fake(['shop.test/*' => Http::response(['message' => 'down'], 500)]);
        Storage::fake('public');
    }

    public function test_design_page_opens(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['banners', 'sections', 'look'] as $tab) {
            $this->get(route('admin.design', ['tab' => $tab]))->assertOk();
        }
    }

    public function test_banners_are_added_ordered_hidden_and_shown_on_home(): void
    {
        $this->actingAs(User::factory()->create());

        $page = Livewire::test(SiteDesign::class)
            ->set('bannerPosition', 'slider')
            ->set('bannerImage', UploadedFile::fake()->image('one.jpg', 1200, 600))
            ->set('bannerLink', '/shop')
            ->call('addBanner')
            ->assertHasNoErrors()
            ->set('bannerImage', UploadedFile::fake()->image('two.jpg', 1200, 600))
            ->call('addBanner')
            ->assertHasNoErrors();

        [$first, $second] = Banner::query()->orderBy('sort_order')->get()->all();
        $this->assertSame(BannerPosition::Slider, $first->position);
        $this->assertSame('/shop', $first->link);
        Storage::disk('public')->assertExists($first->image_path);

        $page->call('moveBanner', $second->id, -1);
        $this->assertSame([$second->id, $first->id], Banner::query()->orderBy('sort_order')->pluck('id')->all());

        $this->get('/')->assertSee($first->imageUrl())->assertSee($second->imageUrl());

        $page->call('toggleBanner', $first->id);
        $this->get('/')->assertDontSee($first->imageUrl())->assertSee($second->imageUrl());

        $page->call('deleteBanner', $second->id);
        $this->assertModelMissing($second);
        Storage::disk('public')->assertMissing($second->image_path);
    }

    public function test_banner_needs_a_picture(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteDesign::class)->call('addBanner')->assertHasErrors('bannerImage');
    }

    public function test_home_sections_follow_admin_order_and_switches(): void
    {
        $this->actingAs(User::factory()->create());
        $chargers = Category::factory()->create(['name' => 'Chargers']);
        Product::factory()->create(['shop_name' => 'Wall Charger', 'site_category_id' => $chargers->id]);

        // Default sections came with the migration; add one for a category.
        Livewire::test(SiteDesign::class)
            ->set('sectionType', HomeSectionType::CategoryProducts->value)
            ->call('addSection')
            ->assertHasErrors('sectionCategoryId')
            ->set('sectionCategoryId', $chargers->id)
            ->call('addSection')
            ->assertHasNoErrors();

        $section = HomeSection::query()->where('type', HomeSectionType::CategoryProducts)->sole();
        Livewire::test(SiteDesign::class)
            ->set("sectionEdits.{$section->id}.title", 'Best chargers')
            ->call('saveSection', $section->id);

        $this->get('/')->assertSee('Best chargers')->assertSee('Wall Charger');

        // New sections go to the bottom; press ↑ until it is just above "New arrivals".
        $page = Livewire::test(SiteDesign::class);
        $newArrivals = HomeSection::query()->where('type', HomeSectionType::NewArrivals)->sole();
        $position = fn (HomeSection $row) => HomeSection::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->search($row->id);

        for ($presses = 0; $position($section) > $position($newArrivals) && $presses < 20; $presses++) {
            $page->call('moveSection', $section->id, -1);
        }

        $this->assertSame($position($newArrivals) - 1, $position($section));
        $this->get('/')->assertSeeInOrder(['Best chargers', 'New arrivals']);

        // Switched off: gone from the home page.
        Livewire::test(SiteDesign::class)->call('toggleSection', $section->id);
        $this->get('/')->assertDontSee('Best chargers');

        // A one-off section cannot be added twice.
        Livewire::test(SiteDesign::class)
            ->set('sectionType', HomeSectionType::NewArrivals->value)
            ->call('addSection')
            ->assertHasErrors('sectionType');
    }

    public function test_notice_and_colours_show_on_the_website(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteDesign::class)
            ->set('noticeEnabled', true)
            ->set('noticeText', 'Eid sale is on!')
            ->set('headerColor', '#123456')
            ->set('accentColor', '#abcdef')
            ->call('saveLook')
            ->assertHasNoErrors();

        $this->get('/')
            ->assertSee('Eid sale is on!')
            ->assertSee('--header-bg: #123456', false)
            ->assertSee('--accent: #abcdef', false);

        Livewire::test(SiteDesign::class)->set('headerColor', 'red; } body { display:none')->call('saveLook')->assertHasErrors('headerColor');
    }

    public function test_sample_content_fills_the_home_page_and_can_run_twice(): void
    {
        $this->seed(SampleContentSeeder::class);
        $this->seed(SampleContentSeeder::class);

        $this->assertSame(10, Category::query()->whereNull('parent_id')->count());
        $this->assertSame(29, Category::query()->whereNotNull('parent_id')->count());
        $this->assertSame(7, Banner::query()->count());
        Storage::disk('public')->assertExists('categories/icons/phone.svg');
        Storage::disk('public')->assertExists('banners/sample/slide-1.svg');

        $this->get('/')
            ->assertOk()
            ->assertSee('banners/sample/slide-1.svg')
            ->assertSee('categories/icons/charger.svg');
    }

    public function test_category_menu_order_and_switches(): void
    {
        $this->actingAs(User::factory()->create());
        $phones = Category::factory()->create(['name' => 'Phones', 'sort_order' => 0]);
        $cables = Category::factory()->create(['name' => 'Cables', 'sort_order' => 1]);

        $this->get('/')->assertSeeInOrder(['Phones', 'Cables']);

        Livewire::test(CategoryIndex::class)->call('move', $cables->id, -1);
        $this->get('/')->assertSeeInOrder(['Cables', 'Phones']);

        Livewire::test(CategoryIndex::class)->call('toggle', $phones->id, 'show_in_menu');
        $this->assertFalse($phones->fresh()->show_in_menu);
        Once::flush(); // the menu is loaded once per request
        $this->assertNotContains($phones->id, Category::menu()->pluck('id')->all());

        Livewire::test(CategoryIndex::class)->call('toggle', $cables->id, 'show_on_home');
        $this->assertFalse($cables->fresh()->show_on_home);
    }
}
