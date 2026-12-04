<?php

namespace App\Livewire\Store;

use App\Services\Cart;
use App\Services\CartPricing;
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

    public function render(Cart $cart, CartPricing $pricing): View
    {
        $lines = $cart->lines();
        $problems = $lines->filter(fn ($line) => $line['quantity'] > $line['product']->maxQuantity());
        $quote = $pricing->quote($lines);

        return view('livewire.store.cart-page', [
            'lines' => $lines,
            'quote' => $quote,
            'subtotal' => $quote['subtotal'],
            'hasProblems' => $problems->isNotEmpty(),
        ])->title(__('Cart'));
    }
}
