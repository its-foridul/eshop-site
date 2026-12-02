<?php

namespace App\Livewire\Store;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::store')]
class Home extends Component
{
    use AddsToCart;

    public function render(): View
    {
        $base = fn () => Product::query()->onSite()->with('mainImage');

        return view('livewire.store.home', [
            'featured' => $base()->where('is_featured', true)->orderBy('sort_order')->latest('id')->take(8)->get(),
            'latest' => $base()->latest('id')->take(12)->get(),
        ]);
    }
}
