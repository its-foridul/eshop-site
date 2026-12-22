<?php

namespace App\Models;

use Database\Factories\ProductSpecFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One detail of a product, e.g. "RAM: 8GB". Shown on the product page and used by the shop filters.
 */
#[Fillable(['product_id', 'name', 'value', 'source', 'sort_order'])]
class ProductSpec extends Model
{
    /** @use HasFactory<ProductSpecFactory> */
    use HasFactory;

    /** Typed by the admin on the product page. */
    public const SOURCE_SPEC = 'spec';

    /** Copied from the product's choices (colour, storage, …). */
    public const SOURCE_VARIANT = 'variant';

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
