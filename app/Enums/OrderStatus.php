<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.status.'.$this->value);
    }

    /**
     * Colour of the status badge.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Confirmed, self::Packed => 'blue',
            self::Shipped => 'violet',
            self::Delivered => 'green',
            self::Cancelled => 'red',
        };
    }

    /**
     * The next step(s) staff can move an order to.
     *
     * @return list<self>
     */
    public function nextSteps(bool $isPickup): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Packed, self::Cancelled],
            self::Packed => $isPickup ? [self::Delivered, self::Cancelled] : [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Cancelled],
            self::Delivered, self::Cancelled => [],
        };
    }

    /**
     * Steps shown on the customer's tracking page.
     *
     * @return list<self>
     */
    public static function track(bool $isPickup): array
    {
        return $isPickup
            ? [self::Pending, self::Confirmed, self::Packed, self::Delivered]
            : [self::Pending, self::Confirmed, self::Packed, self::Shipped, self::Delivered];
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Delivered, self::Cancelled], true);
    }
}
