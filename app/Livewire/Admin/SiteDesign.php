<?php

namespace App\Livewire\Admin;

use App\Enums\BannerPosition;
use App\Enums\HomeSectionType;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HomeSection;
use App\Services\ImageService;
use App\Services\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * "Arrange the website": banners, home page sections, notice line and colours.
 */
#[Layout('layouts::admin')]
class SiteDesign extends Component
{
    use RequiresArea, WithFileUploads;

    #[Url]
    public string $tab = 'banners';

    // New banner
    public string $bannerPosition = 'slider';

    public ?TemporaryUploadedFile $bannerImage = null;

    public string $bannerTitle = '';

    public string $bannerLink = '';

    /** @var array<int, array{title: string, link: string}> banner id => editable fields */
    public array $bannerEdits = [];

    // New section
    public string $sectionType = '';

    public ?int $sectionCategoryId = null;

    /** @var array<int, array{title: string, title_bn: string, item_limit: int}> */
    public array $sectionEdits = [];

    // Notice and colours
    public bool $noticeEnabled = false;

    public string $noticeText = '';

    public string $noticeTextBn = '';

    public string $headerColor = '#000000';

    public string $accentColor = '#f26b1d';

    public function mount(Settings $settings): void
    {
        $this->noticeEnabled = $settings->bool('notice_enabled');
        $this->noticeText = (string) $settings->get('notice_text');
        $this->noticeTextBn = (string) $settings->get('notice_text_bn');
        $this->headerColor = (string) $settings->get('header_color');
        $this->accentColor = (string) $settings->get('accent_color');
        $this->loadEdits();
    }

    private function loadEdits(): void
    {
        $this->bannerEdits = Banner::query()->get()
            ->mapWithKeys(fn (Banner $banner) => [$banner->id => ['title' => (string) $banner->title, 'link' => (string) $banner->link]])
            ->all();

        $this->sectionEdits = HomeSection::query()->get()
            ->mapWithKeys(fn (HomeSection $section) => [$section->id => [
                'title' => (string) $section->title,
                'title_bn' => (string) $section->title_bn,
                'item_limit' => $section->item_limit,
            ]])
            ->all();
    }

    /*
     * ---------- Banners ----------
     */

    public function addBanner(ImageService $images): void
    {
        $this->validate([
            'bannerPosition' => ['required', Rule::enum(BannerPosition::class)],
            'bannerImage' => ['required', 'image', 'max:8192'],
            'bannerTitle' => ['nullable', 'string', 'max:150'],
            'bannerLink' => ['nullable', 'string', 'max:255'],
        ], [], ['bannerImage' => __('Picture'), 'bannerLink' => __('Link')]);

        $position = BannerPosition::from($this->bannerPosition);

        Banner::query()->create([
            'position' => $position,
            'image_path' => $images->store($this->bannerImage, 'banners', $position === BannerPosition::Promo ? 1800 : 1400),
            'title' => trim($this->bannerTitle) ?: null,
            'link' => trim($this->bannerLink) ?: null,
            'sort_order' => (int) Banner::query()->where('position', $position)->max('sort_order') + 1,
        ]);

        $this->reset('bannerImage', 'bannerTitle', 'bannerLink');
        $this->loadEdits();
        session()->flash('ok', __('Banner added.'));
    }

    public function saveBanner(int $id): void
    {
        $this->validate([
            "bannerEdits.{$id}.title" => ['nullable', 'string', 'max:150'],
            "bannerEdits.{$id}.link" => ['nullable', 'string', 'max:255'],
        ]);

        Banner::query()->findOrFail($id)->update([
            'title' => trim($this->bannerEdits[$id]['title'] ?? '') ?: null,
            'link' => trim($this->bannerEdits[$id]['link'] ?? '') ?: null,
        ]);

        session()->flash('ok', __('Saved.'));
    }

    public function toggleBanner(int $id): void
    {
        $banner = Banner::query()->findOrFail($id);
        $banner->update(['is_active' => ! $banner->is_active]);
    }

    public function moveBanner(int $id, int $direction): void
    {
        $banner = Banner::query()->findOrFail($id);
        $this->swapOrder(Banner::query()->where('position', $banner->position), $banner, $direction);
    }

    public function deleteBanner(int $id, ImageService $images): void
    {
        $banner = Banner::query()->findOrFail($id);
        $images->delete($banner->image_path);
        $banner->delete();
        $this->loadEdits();
    }

    /*
     * ---------- Home sections ----------
     */

    public function addSection(): void
    {
        $existing = HomeSection::query()->pluck('type')->map(fn ($type) => $type->value)->all();

        $this->validate([
            'sectionType' => ['required', Rule::enum(HomeSectionType::class), function (string $attribute, mixed $value, \Closure $fail) use ($existing) {
                $type = HomeSectionType::tryFrom((string) $value);

                if ($type && ! $type->isRepeatable() && in_array($type->value, $existing, true)) {
                    $fail(__('This section is already on the home page. Switch it on below.'));
                }
            }],
            'sectionCategoryId' => [Rule::requiredIf($this->sectionType === HomeSectionType::CategoryProducts->value), 'nullable', 'exists:categories,id'],
        ], [], ['sectionType' => __('Section'), 'sectionCategoryId' => __('Category')]);

        $type = HomeSectionType::from($this->sectionType);

        HomeSection::query()->create([
            'type' => $type,
            'category_id' => $type === HomeSectionType::CategoryProducts ? $this->sectionCategoryId : null,
            'item_limit' => $type === HomeSectionType::FeaturedCategories ? 16 : 10,
            'sort_order' => (int) HomeSection::query()->max('sort_order') + 1,
        ]);

        $this->reset('sectionType', 'sectionCategoryId');
        $this->loadEdits();
        session()->flash('ok', __('Section added at the bottom. Move it with ↑ ↓.'));
    }

    public function saveSection(int $id): void
    {
        $this->validate([
            "sectionEdits.{$id}.title" => ['nullable', 'string', 'max:100'],
            "sectionEdits.{$id}.title_bn" => ['nullable', 'string', 'max:100'],
            "sectionEdits.{$id}.item_limit" => ['required', 'integer', 'min:1', 'max:40'],
        ], [], ["sectionEdits.{$id}.item_limit" => __('How many to show')]);

        HomeSection::query()->findOrFail($id)->update([
            'title' => trim($this->sectionEdits[$id]['title'] ?? '') ?: null,
            'title_bn' => trim($this->sectionEdits[$id]['title_bn'] ?? '') ?: null,
            'item_limit' => (int) $this->sectionEdits[$id]['item_limit'],
        ]);

        session()->flash('ok', __('Saved.'));
    }

    public function toggleSection(int $id): void
    {
        $section = HomeSection::query()->findOrFail($id);
        $section->update(['is_active' => ! $section->is_active]);
    }

    public function moveSection(int $id, int $direction): void
    {
        $this->swapOrder(HomeSection::query(), HomeSection::query()->findOrFail($id), $direction);
    }

    public function deleteSection(int $id): void
    {
        HomeSection::query()->findOrFail($id)->delete();
        $this->loadEdits();
    }

    /*
     * ---------- Notice and colours ----------
     */

    public function saveLook(Settings $settings): void
    {
        $this->validate([
            'noticeText' => ['nullable', 'string', 'max:300'],
            'noticeTextBn' => ['nullable', 'string', 'max:300'],
            'headerColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accentColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [], ['headerColor' => __('Header colour'), 'accentColor' => __('Button colour')]);

        $settings->save([
            'notice_enabled' => $this->noticeEnabled,
            'notice_text' => trim($this->noticeText) ?: null,
            'notice_text_bn' => trim($this->noticeTextBn) ?: null,
            'header_color' => strtolower($this->headerColor),
            'accent_color' => strtolower($this->accentColor),
        ]);

        session()->flash('ok', __('Saved.'));
    }

    public function usePreset(string $header, string $accent): void
    {
        $this->headerColor = $header;
        $this->accentColor = $accent;
    }

    /*
     * ---------- Brands ----------
     */

    /** @var array<int, TemporaryUploadedFile|null> brand id => new logo */
    public array $brandLogos = [];

    /**
     * Save a logo picked for a brand (runs as soon as the file is chosen).
     */
    public function updatedBrandLogos(mixed $file, string $brandId, ImageService $images): void
    {
        $this->validate(["brandLogos.{$brandId}" => ['image', 'max:2048']], [], ["brandLogos.{$brandId}" => __('Logo')]);

        $brand = Brand::query()->findOrFail((int) $brandId);
        $images->delete($brand->logo_path);
        $brand->update(['logo_path' => $images->store($this->brandLogos[$brandId], 'brands', 400)]);
        unset($this->brandLogos[$brandId]);
    }

    public function removeBrandLogo(int $id, ImageService $images): void
    {
        $brand = Brand::query()->findOrFail($id);
        $images->delete($brand->logo_path);
        $brand->update(['logo_path' => null]);
    }

    public function toggleBrand(int $id): void
    {
        $brand = Brand::query()->findOrFail($id);
        $brand->update(['show_on_home' => ! $brand->show_on_home]);
    }

    public function moveBrand(int $id, int $direction): void
    {
        $this->swapOrder(Brand::query(), Brand::query()->findOrFail($id), $direction);
    }

    /**
     * Swap a row with its neighbour in display order, renumbering the whole list first.
     *
     * @param  Builder<Model>  $scope
     */
    private function swapOrder(Builder $scope, Model $row, int $direction): void
    {
        $rows = $scope->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $rows->search(fn ($item) => $item->id === $row->id);
        $neighbour = $index === false ? null : $rows->get($index + ($direction < 0 ? -1 : 1));

        if (! $neighbour) {
            return;
        }

        foreach ($rows as $i => $item) {
            $item->update(['sort_order' => $i]);
        }

        $rows[$index]->update(['sort_order' => $index + ($direction < 0 ? -1 : 1)]);
        $neighbour->update(['sort_order' => $index]);
    }

    protected function area(): string
    {
        return 'design';
    }

    public function render(): View
    {
        $banners = Banner::query()->orderBy('sort_order')->orderBy('id')->get()->groupBy(fn (Banner $banner) => $banner->position->value);
        $sections = HomeSection::query()->with('category')->orderBy('sort_order')->orderBy('id')->get();
        $existingTypes = $sections->map(fn (HomeSection $section) => $section->type)->all();

        if ($this->tab === 'brands') {
            Brand::syncFromProducts();
        }

        return view('livewire.admin.site-design', [
            'brands' => $this->tab === 'brands' ? Brand::query()->orderBy('sort_order')->orderBy('name')->get() : collect(),
            'positions' => BannerPosition::cases(),
            'banners' => $banners,
            'sections' => $sections,
            'addableTypes' => array_values(array_filter(
                HomeSectionType::cases(),
                fn (HomeSectionType $type) => $type->isRepeatable() || ! in_array($type, $existingTypes, true),
            )),
            'categories' => Category::query()->whereNull('parent_id')->with('children')->ordered()->get(),
        ])->title(__('Arrange website'));
    }
}
