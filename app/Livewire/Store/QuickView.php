<?php

namespace App\Livewire\Store;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Pop-up with a product's photo, price and buy buttons, opened from a product card
 * without leaving the page.
 */
class QuickView extends Component
{
    use AddsToCart;

    public ?int $productId = null;

    public int $quantity = 1;

    #[On('quick-view')]
    public function open(int $id): void
    {
        $this->productId = Product::query()->onSite()->whereKey($id)->exists() ? $id : null;
        $this->quantity = 1;
    }

    public function close(): void
    {
        $this->productId = null;
    }

    public function changeQuantity(int $by, int $max): void
    {
        $this->quantity = max(1, min(max(1, $max), $this->quantity + $by));
    }

    public function addThis(): void
    {
        if ($this->productId && $this->addToCart($this->productId, $this->quantity)) {
            $this->close();
        }
    }

    public function buyThis(): void
    {
        if ($this->productId) {
            $this->buyNow($this->productId, $this->quantity);
        }
    }

    public function render(): View
    {
        $product = $this->productId ? Product::query()->onSite()->with(['images', 'category'])->find($this->productId) : null;

        return view('livewire.store.quick-view', ['product' => $product]);
    }
}
