<?php

namespace App\Livewire\Store;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::store')]
class Catalog extends Component
{
    use AddsToCart, WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: null)]
    public ?int $category = null;

    #[Url(except: 'new')]
    public string $sort = 'new';

    #[Url(except: false)]
    public bool $inStock = false;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'sort', 'inStock'], true)) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        $search = trim($this->search);

        $products = Product::query()
            ->onSite()
            ->with('mainImage')
            ->when($this->category, fn ($query) => $query->where('category_id', $this->category))
            ->when($this->inStock, fn ($query) => $query->where('stock', '>=', 1))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    foreach (['name', 'name_bn', 'shop_name', 'compatible_models', 'brand', 'sku', 'category_name', 'category_name_bn'] as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }
                });
            })
            ->when($this->sort === 'price_low', fn ($query) => $query->orderByRaw('COALESCE(online_price, shop_price) asc'))
            ->when($this->sort === 'price_high', fn ($query) => $query->orderByRaw('COALESCE(online_price, shop_price) desc'))
            ->when($this->sort === 'new', fn ($query) => $query->orderByDesc('is_featured')->latest('id'))
            ->paginate(24);

        $categoryName = $this->category
            ? Product::query()->where('category_id', $this->category)->first(['category_name', 'category_name_bn'])
            : null;

        $heading = $search !== ''
            ? __('Results for “:q”', ['q' => $search])
            : ($categoryName ? (app()->getLocale() === 'bn' ? ($categoryName->category_name_bn ?: $categoryName->category_name) : $categoryName->category_name) : __('All products'));

        return view('livewire.store.catalog', [
            'products' => $products,
            'heading' => $heading,
        ])->title($heading);
    }
}
