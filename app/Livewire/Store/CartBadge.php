<?php

namespace App\Livewire\Store;

use App\Services\Cart;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Cart link with item count: "header" (with total) or "bottom" (mobile bottom bar).
 */
class CartBadge extends Component
{
    public string $variant = 'header';

    #[On('cart-updated')]
    public function refresh(): void {}

    public function render(Cart $cart): View
    {
        $count = $cart->count();

        return view('livewire.store.cart-badge', [
            'count' => $count,
            'total' => $this->variant === 'header' && $count > 0 ? $cart->subtotal() : 0.0,
        ]);
    }
}
