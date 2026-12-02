<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Bkash = 'bkash';
    case Nagad = 'nagad';

    public function label(): string
    {
        return __('enums.payment.'.$this->value);
    }

    public function isMobile(): bool
    {
        return $this !== self::Cod;
    }

    /**
     * Key the shop software understands.
     */
    public function shopKey(): string
    {
        return $this === self::Cod ? 'cash' : $this->value;
    }
}
