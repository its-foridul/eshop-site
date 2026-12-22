<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductSpec;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductSpec>
 */
class ProductSpecFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => 'RAM',
            'value' => fake()->randomElement(['4GB', '6GB', '8GB', '12GB']),
            'source' => ProductSpec::SOURCE_SPEC,
            'sort_order' => 0,
        ];
    }
}
