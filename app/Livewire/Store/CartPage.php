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
        $products = $cart->lines()->pluck('product')->unique('id')->values();

        if ($products->isNotEmpty()) {
            $sync->refreshQuietly($products);
        }
    }

    public function setQuantity(string $key, int $quantity, Cart $cart): void
    {
        $line = $cart->lines()->firstWhere('key', $key);

        if ($line) {
            $cart->set($key, max(1, min($quantity, max(1, $line['max']))));
            $this->dispatch('cart-updated');
        }
    }

    public function remove(string $key, Cart $cart): void
    {
        $cart->remove($key);
        $this->dispatch('cart-updated');
    }

    public function render(Cart $cart, CartPricing $pricing): View
    {
        $lines = $cart->lines();
        $problems = $lines->filter(fn ($line) => $line['quantity'] > $line['max']);
        $quote = $pricing->quote($lines);

        return view('livewire.store.cart-page', [
            'lines' => $lines,
            'quote' => $quote,
            'subtotal' => $quote['subtotal'],
            'hasProblems' => $problems->isNotEmpty(),
        ])->title(__('Cart'));
    }
}
