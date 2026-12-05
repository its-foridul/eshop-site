<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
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
            'values' => [fake()->randomElement(['Black', 'Silver', 'Blue', 'Gold'])],
            'is_active' => true,
            'extra_price' => 0,
            'sort_order' => 0,
        ];
    }

    /**
     * Linked to its own product in the shop software.
     */
    public function linked(int $shopProductId, float $price, float $stock): static
    {
        return $this->state(fn () => ['shop_product_id' => $shopProductId, 'shop_name' => 'Shop item '.$shopProductId, 'shop_price' => $price, 'stock' => $stock]);
    }
}
