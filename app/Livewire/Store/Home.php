<?php

namespace App\Livewire\Store;

use App\Enums\BannerPosition;
use App\Enums\HomeSectionType;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HomeSection;
use App\Models\Product;
use App\Services\RecentlyViewed;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Home page, built from the banners and sections set in Admin → Arrange website.
 */
#[Layout('layouts::store')]
class Home extends Component
{
    use AddsToCart;

    public function render(): View
    {
        $sections = HomeSection::query()
            ->with('category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HomeSection $section) => ['section' => $section, 'items' => $this->itemsFor($section)])
            ->filter(fn (array $block) => $block['items']->isNotEmpty())
            ->values();

        return view('livewire.store.home', [
            'slides' => Banner::query()->showing(BannerPosition::Slider)->get(),
            'sideBanners' => Banner::query()->showing(BannerPosition::Side)->take(2)->get(),
            'notice' => settings()->bool('notice_enabled') ? settings()->localized('notice_text') : null,
            'knownModels' => Product::knownModels(),
            'blocks' => $sections,
        ]);
    }

    /**
     * What a section shows: banners, categories or products.
     *
     * @return Collection<int, mixed>
     */
    private function itemsFor(HomeSection $section): Collection
    {
        $products = fn (): Builder => Product::query()->onSite()->with('mainImage');

        return match ($section->type) {
            HomeSectionType::PromoBanners => Banner::query()->showing(BannerPosition::Promo)->take(max(1, $section->item_limit))->get(),
            HomeSectionType::FeaturedCategories => Category::homeTiles($section->item_limit),
            HomeSectionType::FeaturedProducts => $products()->where('is_featured', true)->orderBy('sort_order')->latest('id')->take($section->item_limit)->get(),
            HomeSectionType::NewArrivals => $products()->latest('id')->take($section->item_limit)->get(),
            HomeSectionType::CategoryProducts => $section->category && $section->category->is_visible
                ? $products()->inCategory($section->category)->orderByDesc('is_featured')->orderBy('sort_order')->latest('id')->take($section->item_limit)->get()
                : collect(),
            HomeSectionType::Brands => Brand::forHome($section->item_limit),
            HomeSectionType::RecentlyViewed => app(RecentlyViewed::class)->products($section->item_limit),
            // Filled in the next step (sale prices and customer reviews).
            HomeSectionType::FlashSale, HomeSectionType::Testimonials => collect(),
        };
    }
}
