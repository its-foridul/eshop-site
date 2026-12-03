<?php

namespace App\Enums;

/**
 * Where a banner shows on the home page.
 */
enum BannerPosition: string
{
    case Slider = 'slider';
    case Side = 'side';
    case Promo = 'promo';

    public function label(): string
    {
        return __('enums.banner.'.$this->value);
    }

    public function hint(): string
    {
        return match ($this) {
            self::Slider => __('Big sliding pictures at the top. Best size 1200 × 600.'),
            self::Side => __('Two small pictures next to the slider. Best size 600 × 500.'),
            self::Promo => __('Wide offer strips further down. Best size 1600 × 300.'),
        };
    }
}
