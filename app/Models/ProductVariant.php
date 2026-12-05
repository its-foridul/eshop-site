<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One choice of a product, e.g. "Black · 8GB/256GB".
 * Linked to its own shop product → own stock and price; not linked → shares the main
 * product's stock, at the main price plus an optional extra.
 */
#[Fillable(['product_id', 'values', 'swatch', 'product_image_id', 'shop_product_id', 'shop_name', 'shop_price', 'stock', 'online_price', 'extra_price', 'is_active', 'sort_order'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'values' => 'array',
            'shop_product_id' => 'integer',
            'shop_price' => 'decimal:2',
            'stock' => 'decimal:3',
            'online_price' => 'decimal:2',
            'extra_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductImage, $this>
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductImage::class, 'product_image_id');
    }

    /**
     * Linked to a different product in the shop software (own stock and price).
     */
    public function hasOwnShopProduct(): bool
    {
        return $this->shop_product_id !== null && $this->shop_product_id !== (int) $this->product->shop_product_id;
    }

    /**
     * The shop software product a sale of this choice goes to.
     */
    public function shopProductId(): int
    {
        return $this->hasOwnShopProduct() ? (int) $this->shop_product_id : (int) $this->product->shop_product_id;
    }

    /**
     * Pieces the shop has for this choice.
     */
    public function available(): float
    {
        return $this->hasOwnShopProduct() ? (float) $this->stock : (float) $this->product->shop_stock;
    }

    public function maxQuantity(): int
    {
        return $this->is_active ? max(0, (int) floor($this->available())) : 0;
    }

    public function inStock(): bool
    {
        return $this->maxQuantity() >= 1;
    }

    /**
     * Price the customer pays for this choice.
     */
    public function price(): float
    {
        if ($this->online_price !== null) {
            return (float) $this->online_price;
        }

        return $this->hasOwnShopProduct()
            ? (float) $this->shop_price
            : round($this->product->price() + (float) $this->extra_price, 2);
    }

    /**
     * Crossed-out price, when the main product has one and this choice follows the main price.
     */
    public function oldPrice(): ?float
    {
        if ($this->online_price !== null || $this->hasOwnShopProduct() || $this->product->oldPrice() === null) {
            return null;
        }

        return round($this->product->oldPrice() + (float) $this->extra_price, 2);
    }

    /**
     * "Black · 8GB/256GB"
     */
    public function label(): string
    {
        return implode(' · ', array_filter(array_map('trim', (array) $this->values), fn ($value) => $value !== ''));
    }

    /**
     * Product name with the choice, as shown in the cart and orders.
     */
    public function fullName(): string
    {
        return $this->product->displayName().' ('.$this->label().')';
    }
}
