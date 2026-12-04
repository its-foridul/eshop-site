<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Tell me when it is back": a phone number waiting for an out-of-stock product.
 */
#[Fillable(['product_id', 'phone', 'back_in_stock_at', 'notified_at'])]
class StockAlert extends Model
{
    protected function casts(): array
    {
        return [
            'back_in_stock_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
