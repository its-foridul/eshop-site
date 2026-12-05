<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * The visitor's shopping cart, kept in the session as [line key => quantity].
 * The key is the product id, or "product id:choice id" for a product with choices (colour, storage…).
 */
class Cart
{
    private const KEY = 'cart';

    public static function keyFor(Product $product, ?ProductVariant $variant = null): string
    {
        return $variant ? $product->id.':'.$variant->id : (string) $product->id;
    }

    public function add(Product $product, int $quantity = 1, ?ProductVariant $variant = null): void
    {
        $key = self::keyFor($product, $variant);
        $lines = $this->raw();
        $lines[$key] = ($lines[$key] ?? 0) + max(1, $quantity);
        $this->put($lines);
    }

    public function set(string|int $key, int $quantity): void
    {
        $key = (string) $key;
        $lines = $this->raw();

        if ($quantity <= 0) {
            unset($lines[$key]);
        } else {
            $lines[$key] = $quantity;
        }

        $this->put($lines);
    }

    public function remove(string|int $key): void
    {
        $this->set($key, 0);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function isEmpty(): bool
    {
        return $this->raw() === [];
    }

    /**
     * How many of this product (and choice) are already in the cart.
     */
    public function quantityOf(Product $product, ?ProductVariant $variant = null): int
    {
        return $this->raw()[self::keyFor($product, $variant)] ?? 0;
    }

    /**
     * Cart lines. Products (or choices) no longer on the site are dropped.
     *
     * @return Collection<int, array{key: string, product: Product, variant: ProductVariant|null, name: string, quantity: int, max: int, price: float, total: float}>
     */
    public function lines(): Collection
    {
        $raw = $this->raw();

        if ($raw === []) {
            return collect();
        }

        $keys = collect(array_keys($raw))->map(function (string $key) {
            [$productId, $variantId] = array_pad(explode(':', $key, 2), 2, null);

            return ['key' => $key, 'product' => (int) $productId, 'variant' => $variantId !== null ? (int) $variantId : null];
        });

        $products = Product::query()->onSite()->with(['mainImage', 'variants.image'])->whereIn('id', $keys->pluck('product')->unique())->get()->keyBy('id');

        $lines = $keys->map(function (array $key) use ($products, $raw) {
            $product = $products->get($key['product']);

            if (! $product) {
                return null;
            }

            $variant = null;

            if ($product->hasVariants()) {
                $variant = $key['variant'] ? $product->activeVariants()->firstWhere('id', $key['variant']) : null;

                if (! $variant) {
                    return null;
                }
            } elseif ($key['variant'] !== null) {
                return null;
            }

            $quantity = (int) $raw[$key['key']];
            $price = $variant ? $variant->price() : $product->price();

            return [
                'key' => $key['key'],
                'product' => $product,
                'variant' => $variant,
                'name' => $variant ? $variant->fullName() : $product->displayName(),
                'quantity' => $quantity,
                'max' => $variant ? $variant->maxQuantity() : $product->maxQuantity(),
                'price' => $price,
                'total' => round($price * $quantity, 2),
            ];
        })->filter()->values();

        if ($lines->count() !== count($raw)) {
            $this->put($lines->mapWithKeys(fn (array $line) => [$line['key'] => $line['quantity']])->all());
        }

        return $lines;
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum('total'), 2);
    }

    /**
     * @return array<string, int>
     */
    public function raw(): array
    {
        $lines = [];

        foreach ((array) session(self::KEY, []) as $key => $quantity) {
            $lines[(string) $key] = (int) $quantity;
        }

        return $lines;
    }

    /**
     * @param  array<string, int>  $lines
     */
    private function put(array $lines): void
    {
        session([self::KEY => $lines]);
    }
}
