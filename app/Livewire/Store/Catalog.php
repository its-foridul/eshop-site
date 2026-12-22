<?php

namespace App\Livewire\Store;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSpec;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Product list: all products, search results, or one category (with its sub-categories).
 * The sidebar filters by price, stock, brand and the products' details (RAM, display, colour, …).
 */
#[Layout('layouts::store')]
class Catalog extends Component
{
    use AddsToCart, WithPagination;

    /** Separates a detail's name from its value in the "spec" filter, e.g. "RAM::8GB". */
    public const SPEC_SEPARATOR = '::';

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

    /** One brand by its slug (links from the home page). Moved into $brands on load. */
    #[Url(except: '')]
    public string $brand = '';

    /** Brand names ticked in the filter. @var list<string> */
    #[Url(except: [])]
    public array $brands = [];

    /** Ticked details as "Name::Value", e.g. "RAM::8GB". @var list<string> */
    #[Url(except: [])]
    public array $spec = [];

    /** Only products on flash sale now. */
    #[Url(except: false)]
    public bool $sale = false;

    public function mount(?Category $category = null): void
    {
        abort_if($category && ! $category->is_visible, 404);

        $this->category = $category;

        if ($this->brand !== '') {
            $name = Brand::query()->where('slug', $this->brand)->value('name');
            $this->brands = $name ? array_values(array_unique([...$this->brands, $name])) : $this->brands;
            $this->brand = '';
        }
    }

    public function updated(string $property): void
    {
        if (in_array(explode('.', $property)[0], ['search', 'sort', 'inStock', 'minPrice', 'maxPrice', 'perPage', 'model', 'brands', 'spec', 'sale'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('inStock', 'minPrice', 'maxPrice', 'model', 'brand', 'brands', 'spec', 'sale');
        $this->resetPage();
    }

    public function removeBrand(string $name): void
    {
        $this->brands = array_values(array_filter($this->brands, fn ($brand) => $brand !== $name));
        $this->resetPage();
    }

    public function removeSpec(string $choice): void
    {
        $this->spec = array_values(array_filter($this->spec, fn ($item) => $item !== $choice));
        $this->resetPage();
    }

    public function clearPrice(): void
    {
        $this->reset('minPrice', 'maxPrice');
        $this->resetPage();
    }

    /**
     * The ticked details grouped by name: ["RAM" => ["8GB", "12GB"]].
     *
     * @return array<string, list<string>>
     */
    public function selectedSpecs(): array
    {
        $groups = [];

        foreach ($this->spec as $choice) {
            if (! is_string($choice) || ! str_contains($choice, self::SPEC_SEPARATOR)) {
                continue;
            }

            [$name, $value] = explode(self::SPEC_SEPARATOR, $choice, 2);

            if (trim($name) !== '' && trim($value) !== '') {
                $groups[$name][] = $value;
            }
        }

        return $groups;
    }

    /**
     * Products in view before the sidebar filters: the category, search, phone model and flash sale.
     * The filter choices (brands, details, price range) are read from these.
     *
     * @return Builder<Product>
     */
    private function scopedQuery(): Builder
    {
        $search = trim($this->search);
        $model = trim($this->model);

        return Product::query()
            ->onSite()
            ->when($this->sale, fn ($query) => $query->onSaleNow())
            ->when($this->category, fn ($query) => $query->inCategory($this->category))
            ->when($model !== '', fn ($query) => $query->fitsModel($model))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    foreach (['name', 'name_bn', 'shop_name', 'compatible_models', 'extra_models', 'brand', 'sku'] as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }

                    $query->orWhereHas('category', fn ($category) => $category
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%"));
                    $query->orWhereHas('specs', fn ($spec) => $spec->where('value', 'like', "%{$search}%"));
                });
            });
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function applyFilters(Builder $query): Builder
    {
        $price = Product::priceSql();
        $brands = array_values(array_filter($this->brands, fn ($brand) => is_string($brand) && $brand !== ''));

        $query
            ->when($brands !== [], fn ($query) => $query->whereIn('brand', $brands))
            ->when($this->inStock, fn ($query) => $query->where('stock', '>=', 1))
            // Whole taka, bound as integers so every database compares them as numbers.
            ->when(is_numeric($this->minPrice), fn ($query) => $query->whereRaw("{$price} >= ?", [(int) floor((float) $this->minPrice)]))
            ->when(is_numeric($this->maxPrice), fn ($query) => $query->whereRaw("{$price} <= ?", [(int) ceil((float) $this->maxPrice)]));

        // Same detail: any ticked value (8GB or 12GB). Different details: all of them (8GB and AMOLED).
        foreach ($this->selectedSpecs() as $name => $values) {
            $query->whereHas('specs', fn ($spec) => $spec->where('name', $name)->whereIn('value', $values));
        }

        return $query;
    }

    /**
     * Brands in view, for the brand ticks.
     *
     * @param  Builder<Product>  $scoped
     * @return Collection<int, string>
     */
    private function brandOptions(Builder $scoped): Collection
    {
        return (clone $scoped)
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->reorder()
            ->distinct()
            ->pluck('brand')
            ->merge($this->brands)
            ->unique(fn ($name) => mb_strtolower((string) $name))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Details in view, grouped by name, in the order the admin wrote them: ["RAM" => ["4GB", "8GB"]].
     *
     * @param  Builder<Product>  $scoped
     * @return Collection<string, Collection<int, string>>
     */
    private function specOptions(Builder $scoped): Collection
    {
        $rows = ProductSpec::query()
            ->whereIn('product_id', (clone $scoped)->reorder()->select('products.id'))
            ->selectRaw('name, value, min(sort_order) as position')
            ->groupBy('name', 'value')
            ->get();

        return $rows
            ->groupBy(fn (ProductSpec $spec) => mb_strtolower(trim($spec->name)))
            ->sortBy(fn (Collection $specs) => $specs->min('position'))
            ->mapWithKeys(fn (Collection $specs) => [
                $specs->first()->name => $specs->pluck('value')
                    ->unique(fn ($value) => mb_strtolower(trim($value)))
                    ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                    ->values(),
            ]);
    }

    /**
     * Lowest and highest price in view, for the price slider.
     *
     * @param  Builder<Product>  $scoped
     * @return array{min: int, max: int}
     */
    private function priceBounds(Builder $scoped): array
    {
        $price = Product::priceSql();
        $row = (clone $scoped)->reorder()->toBase()->selectRaw("min({$price}) as low, max({$price}) as high")->first();

        return [
            'min' => (int) floor((float) ($row->low ?? 0)),
            'max' => (int) ceil((float) ($row->high ?? 0)),
        ];
    }

    public function render(): View
    {
        $search = trim($this->search);
        $model = trim($this->model);
        $price = Product::priceSql();
        $scoped = $this->scopedQuery();

        $products = $this->applyFilters(clone $scoped)
            ->with('mainImage')
            ->withAvg(['reviews' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews' => fn ($query) => $query->where('is_approved', true)])
            ->when($this->sort === 'price_low', fn ($query) => $query->orderByRaw("{$price} asc"))
            ->when($this->sort === 'price_high', fn ($query) => $query->orderByRaw("{$price} desc"))
            ->when($this->sort === 'name', fn ($query) => $query->orderByRaw('COALESCE(name, shop_name) asc'))
            ->when($this->sort === 'new', fn ($query) => $query->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'))
            ->paginate(in_array($this->perPage, [24, 48, 96], true) ? $this->perPage : 24);

        $selectedSpecs = $this->selectedSpecs();
        $activeCount = count($this->brands) + count($this->spec) + (int) $this->inStock + (int) $this->sale
            + (int) ($this->minPrice !== '' || $this->maxPrice !== '');

        $heading = match (true) {
            $model !== '' => __('For :model', ['model' => $model]),
            $this->sale => __('Flash sale'),
            $search !== '' => __('Results for “:q”', ['q' => $search]),
            $this->category !== null => $this->category->label(),
            count($this->brands) === 1 => $this->brands[0],
            default => __('All products'),
        };

        $this->category?->loadMissing('parent', 'children');

        return view('livewire.store.catalog', [
            'products' => $products,
            'heading' => $heading,
            'tree' => Category::tree(),
            'subCategories' => $this->category?->children->where('is_visible', true) ?? collect(),
            'knownModels' => Product::knownModels(),
            'brandOptions' => $this->brandOptions($scoped),
            'specOptions' => $this->specOptions($scoped),
            'priceBounds' => $this->priceBounds($scoped),
            'selectedSpecs' => $selectedSpecs,
            'activeCount' => $activeCount,
        ])->title($heading);
    }
}
