<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Discount code typed at checkout, e.g. EID50 (৳50 off) or EID10 (10% off).
 */
#[Fillable(['code', 'type', 'value', 'min_order', 'max_discount', 'starts_at', 'ends_at', 'usage_limit', 'per_phone_limit', 'used_count', 'is_active'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'usage_limit' => 'integer',
            'per_phone_limit' => 'integer',
            'used_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function findByCode(string $code): ?self
    {
        return static::query()->where('code', strtoupper(trim($code)))->first();
    }

    /**
     * Why this coupon cannot be used now, or null when it can.
     */
    public function problemFor(float $productsTotal, ?string $phone = null): ?string
    {
        return match (true) {
            ! $this->is_active => __('This coupon is not active.'),
            $this->starts_at && $this->starts_at->isFuture() => __('This coupon starts on :date.', ['date' => bn_digits($this->starts_at->format('d M, h:i A'))]),
            $this->ends_at && $this->ends_at->isPast() => __('This coupon has expired.'),
            $this->usage_limit !== null && $this->used_count >= $this->usage_limit => __('This coupon has been fully used.'),
            $productsTotal < (float) $this->min_order => __('Buy at least :amount to use this coupon.', ['amount' => money($this->min_order)]),
            $phone && $this->per_phone_limit !== null && $this->timesUsedBy($phone) >= $this->per_phone_limit => __('You have already used this coupon.'),
            default => null,
        };
    }

    /**
     * Discount for a products total (never more than the total).
     */
    public function discountFor(float $productsTotal): float
    {
        $discount = $this->type === 'percent'
            ? $productsTotal * (float) $this->value / 100
            : (float) $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(max(0, min($discount, $productsTotal)), 2);
    }

    public function timesUsedBy(string $phone): int
    {
        return Order::query()
            ->where('coupon_code', $this->code)
            ->where('phone', $phone)
            ->where('status', '!=', 'cancelled')
            ->count();
    }

    /**
     * "৳50 off" / "10% off (up to ৳200)".
     */
    public function label(): string
    {
        $label = $this->type === 'percent'
            ? __(':value% off', ['value' => bn_digits((float) $this->value + 0)])
            : __(':amount off', ['amount' => money($this->value)]);

        return $this->max_discount !== null && $this->type === 'percent'
            ? $label.' '.__('(up to :amount)', ['amount' => money($this->max_discount)])
            : $label;
    }
}
