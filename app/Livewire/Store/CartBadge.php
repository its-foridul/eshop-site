<?php

namespace App\Livewire\Store;

use App\Services\Cart;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CartBadge extends Component
{
    #[On('cart-updated')]
    public function refresh(): void {}

    public function render(Cart $cart): View
    {
        return view('livewire.store.cart-badge', ['count' => $cart->count()]);
    }
}
