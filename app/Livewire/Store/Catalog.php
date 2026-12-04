<?php

namespace App\Livewire\Store;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Product list: all products, search results, or one category (with its sub-categories).
 */
#[Layout('layouts::store')]
class Catalog extends Component
{
    use AddsToCart, WithPagination;

    public ?Category $category = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'new')]
    public string $sort = 'new';

    #[Url(except: false)]
    public bool $inStock = false;

    #[Url(as: 'min', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max', except: '')]
    public string $maxPrice = '';

    #[Url(as: 'show', except: 24)]
    public int $perPage = 24;

    /** Phone model, e.g. "Redmi Note 13": only products that fit it. */
    #[Url(except: '')]
    public string $model = '';

    #[Url(except: '')]
    public string $brand = '';

    /** Only products on flash sale now. */
    #[Url(except: false)]
    public bool $sale = false;

    public function mount(?Category $category = null): void
    {
        abort_if($category && ! $category->is_visible, 404);

        $this->category = $category;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'sort', 'inStock', 'minPrice', 'maxPrice', 'perPage', 'model', 'brand', 'sale'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('inStock', 'minPrice', 'maxPrice', 'model', 'brand', 'sale');
        $this->resetPage();
    }

    public function render(): View
    {
        $search = trim($this->search);
        $model = trim($this->model);
        $brand = $this->brand !== '' ? Brand::query()->where('slug', $this->brand)->first() : null;
        $price = Product::priceSql();

        $products = Product::query()
            ->onSite()
            ->with('mainImage')
            ->withAvg(['reviews' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews' => fn ($query) => $query->where('is_approved', true)])
            ->when($this->sale, fn ($query) => $query->onSaleNow())
            ->when($this->category, fn ($query) => $query->inCategory($this->category))
            ->when($model !== '', fn ($query) => $query->fitsModel($model))
            ->when($brand, fn ($query) => $query->where('brand', $brand->name))
            ->when($this->inStock, fn ($query) => $query->where('stock', '>=', 1))
            // Whole taka, bound as integers so every database compares them as numbers.
            ->when(is_numeric($this->minPrice), fn ($query) => $query->whereRaw("{$price} >= ?", [(int) floor((float) $this->minPrice)]))
            ->when(is_numeric($this->maxPrice), fn ($query) => $query->whereRaw("{$price} <= ?", [(int) ceil((float) $this->maxPrice)]))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    foreach (['name', 'name_bn', 'shop_name', 'compatible_models', 'extra_models', 'brand', 'sku'] as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }

                    $query->orWhereHas('category', fn ($category) => $category
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%"));
                });
            })
            ->when($this->sort === 'price_low', fn ($query) => $query->orderByRaw("{$price} asc"))
            ->when($this->sort === 'price_high', fn ($query) => $query->orderByRaw("{$price} desc"))
            ->when($this->sort === 'name', fn ($query) => $query->orderByRaw('COALESCE(name, shop_name) asc'))
            ->when($this->sort === 'new', fn ($query) => $query->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'))
            ->paginate(in_array($this->perPage, [24, 48, 96], true) ? $this->perPage : 24);

        $heading = match (true) {
            $model !== '' => __('For :model', ['model' => $model]),
            $this->sale => __('Flash sale'),
            $search !== '' => __('Results for “:q”', ['q' => $search]),
            $this->category !== null => $this->category->label(),
            $brand !== null => $brand->name,
            default => __('All products'),
        };

        $this->category?->loadMissing('parent', 'children');

        return view('livewire.store.catalog', [
            'products' => $products,
            'heading' => $heading,
            'tree' => Category::tree(),
            'subCategories' => $this->category?->children->where('is_visible', true) ?? collect(),
            'knownModels' => Product::knownModels(),
            'brands' => Brand::forHome(50),
        ])->title($heading);
    }
}
