<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * The visitor's shopping cart, kept in the session as [product id => quantity].
 */
class Cart
{
    private const KEY = 'cart';

    public function add(Product $product, int $quantity = 1): void
    {
        $lines = $this->raw();
        $lines[$product->id] = ($lines[$product->id] ?? 0) + max(1, $quantity);
        $this->put($lines);
    }

    public function set(int $productId, int $quantity): void
    {
        $lines = $this->raw();

        if ($quantity <= 0) {
            unset($lines[$productId]);
        } else {
            $lines[$productId] = $quantity;
        }

        $this->put($lines);
    }

    public function remove(int $productId): void
    {
        $this->set($productId, 0);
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
     * Cart lines with the product, quantity and line total. Products no longer on the site are dropped.
     *
     * @return Collection<int, array{product: Product, quantity: int, price: float, total: float}>
     */
    public function lines(): Collection
    {
        $raw = $this->raw();

        if ($raw === []) {
            return collect();
        }

        $products = Product::query()->onSite()->with('mainImage')->whereIn('id', array_keys($raw))->get()->keyBy('id');

        if ($products->count() !== count($raw)) {
            $this->put(array_intersect_key($raw, $products->all()));
        }

        return $products->map(function (Product $product) use ($raw) {
            $quantity = (int) $raw[$product->id];

            return [
                'product' => $product,
                'quantity' => $quantity,
                'price' => $product->price(),
                'total' => round($product->price() * $quantity, 2),
            ];
        })->values();
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum('total'), 2);
    }

    /**
     * @return array<int, int>
     */
    public function raw(): array
    {
        return array_map('intval', (array) session(self::KEY, []));
    }

    /**
     * @param  array<int, int>  $lines
     */
    private function put(array $lines): void
    {
        session([self::KEY => $lines]);
    }
}
