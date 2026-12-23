<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who did what to an order, and when.
 */
#[Fillable(['order_id', 'user_id', 'action', 'note'])]
class OrderLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * What happened, in words.
     */
    public function label(): string
    {
        return match ($this->action) {
            'payment_verified' => __('Payment marked as received'),
            'edited' => __('Order changed'),
            'sent_to_shop' => __('Saved in the shop software'),
            'courier_booked' => __('Sent to Steadfast courier'),
            'courier_status' => __('Courier update'),
            default => OrderStatus::tryFrom($this->action)?->label() ?? $this->action,
        };
    }
}
