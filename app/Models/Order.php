<?php

namespace App\Models;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['order_no', 'status', 'customer_name', 'phone', 'address', 'delivery_method', 'delivery_area', 'payment_method', 'transaction_ref', 'payer_number', 'payment_verified_at', 'subtotal', 'delivery_charge', 'coupon_code', 'discount', 'discount_note', 'total', 'customer_note', 'admin_note', 'cancel_reason', 'confirmed_at', 'packed_at', 'shipped_at', 'delivered_at', 'cancelled_at', 'shop_invoice_no', 'shop_synced_at', 'shop_sync_error', 'courier', 'courier_consignment_id', 'courier_tracking_code', 'courier_status', 'courier_cod_amount', 'courier_sent_at', 'courier_checked_at', 'courier_error'])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'delivery_method' => DeliveryMethod::class,
            'payment_method' => PaymentMethod::class,
            'subtotal' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'payment_verified_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'packed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'shop_synced_at' => 'datetime',
            'courier_cod_amount' => 'decimal:2',
            'courier_sent_at' => 'datetime',
            'courier_checked_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class)->latest('id');
    }

    /**
     * Money the courier should collect: the full total for cash on delivery, nothing when paid by bKash/Nagad.
     */
    public function amountToCollect(): float
    {
        return $this->payment_method->isMobile() ? 0.0 : (float) $this->total;
    }

    public function isWithCourier(): bool
    {
        return $this->courier_consignment_id !== null;
    }

    /**
     * Staff can change products, prices and customer details until the order is packed or with the courier.
     */
    public function canBeEdited(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true) && ! $this->isWithCourier();
    }

    public function isPickup(): bool
    {
        return $this->delivery_method === DeliveryMethod::Pickup;
    }

    /**
     * bKash/Nagad payment still waiting for staff to check the TrxID.
     */
    public function awaitingPaymentCheck(): bool
    {
        return $this->payment_method->isMobile() && ! $this->payment_verified_at && $this->status !== OrderStatus::Cancelled;
    }

    /**
     * When the order reached a status (for the tracking timeline).
     */
    public function reachedAt(OrderStatus $status): ?Carbon
    {
        return match ($status) {
            OrderStatus::Pending => $this->created_at,
            OrderStatus::Confirmed => $this->confirmed_at,
            OrderStatus::Packed => $this->packed_at,
            OrderStatus::Shipped => $this->shipped_at,
            OrderStatus::Delivered => $this->delivered_at,
            OrderStatus::Cancelled => $this->cancelled_at,
        };
    }
}
