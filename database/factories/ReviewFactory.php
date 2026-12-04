<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => fake()->name(),
            'phone' => '017'.fake()->numerify('########'),
            'rating' => 5,
            'comment' => fake()->sentence(),
            'is_approved' => true,
        ];
    }
}
