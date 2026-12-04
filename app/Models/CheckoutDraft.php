<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A checkout the customer started (mobile number typed) but may not have finished.
 * Staff can call them from Admin → Unfinished orders.
 */
#[Fillable(['session_id', 'customer_name', 'phone', 'address', 'items', 'subtotal', 'order_id', 'contacted_at', 'note'])]
class CheckoutDraft extends Model
{
    protected function casts(): array
    {
        return [
            'items' => 'array',
            'subtotal' => 'decimal:2',
            'contacted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
