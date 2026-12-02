<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'shop_product_id' => fake()->unique()->numberBetween(1, 1000000),
            'slug' => Str::slug($name).'-'.Str::random(4),
            'sku' => 'P'.fake()->unique()->numerify('######'),
            'shop_name' => ucfirst($name),
            'category_id' => 1,
            'category_name' => 'Cables',
            'shop_price' => 150,
            'stock' => 10,
            'is_visible' => true,
            'in_shop' => true,
            'synced_at' => now(),
        ];
    }
}
