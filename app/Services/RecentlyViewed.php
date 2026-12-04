<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/**
 * Products the visitor looked at, newest first, kept in the session.
 */
class RecentlyViewed
{
    private const KEY = 'recently_viewed';

    private const MAX = 12;

    public function add(Product $product): void
    {
        $ids = array_values(array_filter(
            (array) session(self::KEY, []),
            fn ($id) => (int) $id !== $product->id,
        ));

        array_unshift($ids, $product->id);
        session([self::KEY => array_slice($ids, 0, self::MAX)]);
    }

    /**
     * @return Collection<int, Product>
     */
    public function products(int $limit = 10, ?int $exceptId = null): Collection
    {
        $ids = array_values(array_filter(array_map('intval', (array) session(self::KEY, [])), fn ($id) => $id !== $exceptId));

        if ($ids === []) {
            return new Collection;
        }

        $products = Product::query()->onSite()->with('mainImage')->whereIn('id', $ids)->get()->keyBy('id');

        return new Collection(array_values(array_filter(
            array_map(fn ($id) => $products->get($id), array_slice($ids, 0, $limit)),
        )));
    }
}
