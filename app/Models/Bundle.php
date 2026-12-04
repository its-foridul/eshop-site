<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * "Buy together" offer: when all its products are in the cart, each full set gets the discount.
 */
#[Fillable(['name', 'name_bn', 'discount', 'is_active'])]
class Bundle extends Model
{
    protected function casts(): array
    {
        return [
            'discount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function label(): string
    {
        return app()->getLocale() === 'bn' ? ($this->name_bn ?: $this->name) : $this->name;
    }

    /**
     * Price of one full set without and with the offer.
     *
     * @return array{normal: float, offer: float}
     */
    public function setPrice(): array
    {
        $normal = round($this->products->sum(fn (Product $product) => $product->price()), 2);

        return ['normal' => $normal, 'offer' => round(max(0, $normal - (float) $this->discount), 2)];
    }

    /**
     * How many full sets a cart holds.
     *
     * @param  array<int, int>  $cart  product id => quantity
     */
    public function setsIn(array $cart): int
    {
        if ($this->products->isEmpty()) {
            return 0;
        }

        return (int) $this->products->map(fn (Product $product) => $cart[$product->id] ?? 0)->min();
    }

    /**
     * All products of the offer are on the site and in stock.
     */
    public function isAvailable(): bool
    {
        return $this->is_active
            && $this->products->count() >= 2
            && $this->products->every(fn (Product $product) => $product->is_visible && $product->in_shop && $product->inStock());
    }
}
