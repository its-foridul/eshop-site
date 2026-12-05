<?php

namespace App\Livewire\Store;

use App\Models\Product;
use App\Services\Cart;

/**
 * "Add to cart" and "Buy now" buttons on product cards and the product page.
 * A product with choices (colour, storage…) needs a choice; from a card it opens the product page.
 */
trait AddsToCart
{
    /**
     * Put the product (and choice) in the cart. Returns false when nothing could be added.
     */
    public function addToCart(int $productId, int $quantity = 1, ?int $variantId = null): bool
    {
        $product = Product::query()->onSite()->with('variants')->find($productId);

        if (! $product) {
            $this->dispatch('added-to-cart', message: __('Sorry, this item is out of stock.'));

            return false;
        }

        $variant = null;

        if ($product->hasVariants()) {
            $variant = $variantId ? $product->activeVariants()->firstWhere('id', $variantId) : null;

            if (! $variant) {
                $this->redirectRoute('product', $product);

                return false;
            }
        }

        $max = $variant ? $variant->maxQuantity() : $product->maxQuantity();
        $name = $variant ? $variant->fullName() : $product->displayName();

        if ($max < 1) {
            $this->dispatch('added-to-cart', message: __('Sorry, this item is out of stock.'));

            return false;
        }

        $cart = app(Cart::class);
        $inCart = $cart->quantityOf($product, $variant);

        if ($inCart >= $max) {
            $this->dispatch('added-to-cart', message: __('You already have all :qty in stock in your cart.', ['qty' => bn_digits($max)]));

            return false;
        }

        $cart->add($product, max(1, min($quantity, $max - $inCart)), $variant);

        $this->dispatch('cart-updated');
        $this->dispatch('added-to-cart', message: __('“:name” added to cart', ['name' => $name]));
        $this->dispatch('pixel', name: 'AddToCart', data: [
            'content_ids' => [(string) ($variant ? $variant->shopProductId() : $product->shop_product_id)],
            'content_name' => $name,
            'content_type' => 'product',
            'value' => $variant ? $variant->price() : $product->price(),
            'currency' => 'BDT',
        ]);

        return true;
    }

    /**
     * Add the product (if not already in the cart) and go straight to checkout.
     * The quantity can still be changed on the checkout page.
     */
    public function buyNow(int $productId, int $quantity = 1, ?int $variantId = null): void
    {
        $key = $variantId ? $productId.':'.$variantId : (string) $productId;
        $alreadyInCart = isset(app(Cart::class)->raw()[$key]);

        if ($alreadyInCart || $this->addToCart($productId, $quantity, $variantId)) {
            $this->redirectRoute('checkout');
        }
    }
}
