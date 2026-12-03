<?php

namespace Database\Factories;

use App\Enums\BannerPosition;
use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'position' => BannerPosition::Slider,
            'image_path' => 'banners/'.fake()->uuid().'.jpg',
            'title' => fake()->words(3, true),
            'link' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
