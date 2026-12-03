<?php

namespace App\Livewire\Store;

use App\Models\Product;
use App\Services\CatalogSync;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::store')]
class ProductPage extends Component
{
    use AddsToCart;

    public Product $product;

    public int $quantity = 1;

    public function mount(Product $product, CatalogSync $sync): void
    {
        abort_unless($product->is_visible && $product->in_shop, 404);

        // Fresh price and stock when the data is more than 5 minutes old.
        if (! $product->synced_at || $product->synced_at->lt(now()->subMinutes(5))) {
            $sync->refreshQuietly(collect([$product]));
            $product->refresh();
            abort_unless($product->in_shop, 404);
        }

        $this->product = $product;
    }

    public function updatedQuantity(): void
    {
        $this->quantity = max(1, min(max(1, $this->product->maxQuantity()), (int) $this->quantity));
    }

    public function changeQuantity(int $by): void
    {
        $this->quantity += $by;
        $this->updatedQuantity();
    }

    public function add(): void
    {
        $this->addToCart($this->product->id, max(1, $this->quantity));
    }

    /**
     * "Buy now" for this product with the chosen quantity.
     */
    public function buyThis(): void
    {
        $this->buyNow($this->product->id, max(1, $this->quantity));
    }

    public function render(): View
    {
        $this->product->load(['images', 'category.parent']);

        $related = Product::query()->onSite()->with('mainImage')
            ->when($this->product->site_category_id, fn ($query) => $query->where('site_category_id', $this->product->site_category_id))
            ->whereKeyNot($this->product->id)
            ->inRandomOrder()
            ->take(5)
            ->get();

        $images = $this->product->images->map->url();

        if ($images->isEmpty() && $this->product->shop_image_url) {
            $images = collect([$this->product->shop_image_url]);
        }

        return view('livewire.store.product-page', [
            'images' => $images->values(),
            'related' => $related,
        ])->title($this->product->displayName());
    }
}
