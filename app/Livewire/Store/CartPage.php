<?php

namespace App\Livewire\Store;

use App\Services\Cart;
use App\Services\CatalogSync;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::store')]
class CartPage extends Component
{
    public function mount(Cart $cart, CatalogSync $sync): void
    {
        // Show fresh price and stock.
        $products = $cart->lines()->pluck('product');

        if ($products->isNotEmpty()) {
            $sync->refreshQuietly($products);
        }
    }

    public function setQuantity(int $productId, int $quantity, Cart $cart): void
    {
        $line = $cart->lines()->firstWhere('product.id', $productId);

        if ($line) {
            $cart->set($productId, max(1, min($quantity, max(1, $line['product']->maxQuantity()))));
            $this->dispatch('cart-updated');
        }
    }

    public function remove(int $productId, Cart $cart): void
    {
        $cart->remove($productId);
        $this->dispatch('cart-updated');
    }

    public function render(Cart $cart): View
    {
        $lines = $cart->lines();
        $problems = $lines->filter(fn ($line) => $line['quantity'] > $line['product']->maxQuantity());

        return view('livewire.store.cart-page', [
            'lines' => $lines,
            'subtotal' => round($lines->sum('total'), 2),
            'hasProblems' => $problems->isNotEmpty(),
        ])->title(__('Cart'));
    }
}
