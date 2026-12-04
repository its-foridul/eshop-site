<?php

namespace App\Livewire\Store;

use App\Models\Product;
use App\Services\Cart;

/**
 * "Add to cart" and "Buy now" buttons on product cards and the product page.
 */
trait AddsToCart
{
    /**
     * Put the product in the cart. Returns false when nothing could be added.
     */
    public function addToCart(int $productId, int $quantity = 1): bool
    {
        $product = Product::query()->onSite()->find($productId);

        if (! $product || ! $product->inStock()) {
            $this->dispatch('added-to-cart', message: __('Sorry, this item is out of stock.'));

            return false;
        }

        $cart = app(Cart::class);
        $inCart = $cart->raw()[$product->id] ?? 0;

        if ($inCart >= $product->maxQuantity()) {
            $this->dispatch('added-to-cart', message: __('You already have all :qty in stock in your cart.', ['qty' => bn_digits($product->maxQuantity())]));

            return false;
        }

        $cart->add($product, max(1, min($quantity, $product->maxQuantity() - $inCart)));

        $this->dispatch('cart-updated');
        $this->dispatch('added-to-cart', message: __('“:name” added to cart', ['name' => $product->displayName()]));
        $this->dispatch('pixel', name: 'AddToCart', data: [
            'content_ids' => [(string) $product->shop_product_id],
            'content_name' => $product->displayName(),
            'content_type' => 'product',
            'value' => $product->price(),
            'currency' => 'BDT',
        ]);

        return true;
    }

    /**
     * Add the product (if not already in the cart) and go straight to checkout.
     * The quantity can still be changed on the checkout page.
     */
    public function buyNow(int $productId, int $quantity = 1): void
    {
        $alreadyInCart = isset(app(Cart::class)->raw()[$productId]);

        if ($alreadyInCart || $this->addToCart($productId, $quantity)) {
            $this->redirectRoute('checkout');
        }
    }
}
