<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'SAVE'.Str::upper(Str::random(4)),
            'type' => 'fixed',
            'value' => 50,
            'min_order' => 0,
            'is_active' => true,
        ];
    }

    public function percent(float $value, ?float $max = null): static
    {
        return $this->state(['type' => 'percent', 'value' => $value, 'max_discount' => $max]);
    }
}
