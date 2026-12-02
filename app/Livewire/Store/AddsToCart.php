<?php

namespace App\Livewire\Store;

use App\Models\Product;
use App\Services\Cart;

/**
 * "Add to cart" button on product cards and the product page.
 */
trait AddsToCart
{
    public function addToCart(int $productId, int $quantity = 1): void
    {
        $product = Product::query()->onSite()->find($productId);

        if (! $product || ! $product->inStock()) {
            $this->dispatch('added-to-cart', message: __('Sorry, this item is out of stock.'));

            return;
        }

        $cart = app(Cart::class);
        $inCart = $cart->raw()[$product->id] ?? 0;
        $quantity = max(1, min($quantity, $product->maxQuantity() - $inCart));

        if ($inCart >= $product->maxQuantity()) {
            $this->dispatch('added-to-cart', message: __('You already have all :qty in stock in your cart.', ['qty' => bn_digits($product->maxQuantity())]));

            return;
        }

        $cart->add($product, $quantity);

        $this->dispatch('cart-updated');
        $this->dispatch('added-to-cart', message: __('“:name” added to cart', ['name' => $product->displayName()]));
    }
}
