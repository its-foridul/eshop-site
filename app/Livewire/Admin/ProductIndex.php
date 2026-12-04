<?php

namespace App\Livewire\Admin;

use App\Exceptions\ShopApiException;
use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogSync;
use App\Services\ShopApi;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Products on the website, and the picker to add more from the shop software.
 */
#[Layout('layouts::admin')]
class ProductIndex extends Component
{
    use RequiresArea, WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filter = '';

    // Picker (shop products)
    public bool $picking = false;

    public string $shopSearch = '';

    public int $shopPage = 1;

    /** @var list<array<string, mixed>> */
    public array $shopRows = [];

    /** @var array{current_page?: int, last_page?: int, total?: int} */
    public array $shopMeta = [];

    public ?string $shopError = null;

    /** @var list<int> shop product ids ticked in the picker */
    public array $selected = [];

    /** Website category the ticked products are added to. */
    public ?int $addCategoryId = null;

    #[Url(as: 'category', except: null)]
    public ?int $categoryFilter = null;

    public ?string $syncMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function openPicker(): void
    {
        $this->picking = true;
        $this->selected = [];
        $this->shopPage = 1;
        $this->loadShop();
    }

    public function updatedShopSearch(): void
    {
        $this->shopPage = 1;
        $this->loadShop();
    }

    public function shopGoto(int $page): void
    {
        $this->shopPage = max(1, $page);
        $this->loadShop();
    }

    public function loadShop(): void
    {
        try {
            $result = app(ShopApi::class)->products($this->shopSearch, $this->shopPage, null, 20);
            $this->shopRows = $result['data'];
            $this->shopMeta = $result['meta'];
            $this->shopError = null;
        } catch (ShopApiException $e) {
            $this->shopRows = [];
            $this->shopError = $e->getMessage();
        }
    }

    /**
     * Add the ticked shop products to the website.
     */
    public function addSelected(CatalogSync $sync, ShopApi $api): void
    {
        $this->validate(
            ['addCategoryId' => ['required', 'integer', 'exists:categories,id']],
            ['addCategoryId.required' => __('Choose the website category for these products.')],
        );

        // Ticks can be on several pages of the picker, so fetch them all fresh.
        try {
            $rows = collect($api->lookup(array_map('intval', $this->selected)));
        } catch (ShopApiException $e) {
            $this->shopError = $e->getMessage();

            return;
        }

        foreach ($rows as $row) {
            $sync->add($row, $this->addCategoryId);
        }

        $count = $rows->count();
        $this->selected = [];
        $this->picking = false;

        session()->flash('ok', __(':count product(s) added. Now add photos and text for the website.', ['count' => bn_digits($count)]));
        $this->redirectRoute('admin.products');
    }

    public function toggleVisible(int $id): void
    {
        $product = Product::query()->findOrFail($id);
        $product->update(['is_visible' => ! $product->is_visible]);
    }

    public function toggleFeatured(int $id): void
    {
        $product = Product::query()->findOrFail($id);
        $product->update(['is_featured' => ! $product->is_featured]);
    }

    public function syncAll(CatalogSync $sync): void
    {
        try {
            $count = $sync->refresh();
            $this->syncMessage = __('Price and stock of :count product(s) updated from the shop.', ['count' => bn_digits($count)]);
        } catch (ShopApiException $e) {
            $this->syncMessage = $e->getMessage();
        }
    }

    protected function area(): string
    {
        return 'products';
    }

    public function render(): View
    {
        $search = trim($this->search);

        $products = Product::query()
            ->with(['mainImage', 'category'])
            ->when($this->categoryFilter, function ($q) {
                $category = Category::query()->find($this->categoryFilter);
                $category ? $q->inCategory($category) : $q;
            })
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('name_bn', 'like', "%{$search}%")
                ->orWhere('shop_name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")))
            ->when($this->filter === 'hidden', fn ($q) => $q->where(fn ($q) => $q->where('is_visible', false)->orWhere('in_shop', false)))
            ->when($this->filter === 'out', fn ($q) => $q->where('stock', '<', 1))
            ->when($this->filter === 'no_photo', fn ($q) => $q->doesntHave('images'))
            ->when($this->filter === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($this->filter === 'no_category', fn ($q) => $q->whereNull('site_category_id'))
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(30);

        $onSite = Product::query()->pluck('shop_product_id')->map(fn ($id) => (int) $id)->all();

        return view('livewire.admin.product-index', [
            'products' => $products,
            'onSite' => $onSite,
            'categories' => Category::query()->whereNull('parent_id')->with('children')->ordered()->get(),
        ])->title(__('Products'));
    }
}
