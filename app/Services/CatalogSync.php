<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use App\Models\Brand;
use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Brings shop data (price, stock, category, …) into the website's products.
 * The website's own name, text, photos and online price are never touched.
 */
class CatalogSync
{
    public function __construct(private ShopApi $api) {}

    /**
     * Add a shop product to the website (or return it if already added).
     *
     * @param  array<string, mixed>  $row  product row from the shop API
     * @param  int|null  $siteCategoryId  website category to put it in
     */
    public function add(array $row, ?int $siteCategoryId = null): Product
    {
        $existing = Product::query()->where('shop_product_id', (int) $row['id'])->first();

        if ($existing) {
            return $existing;
        }

        $product = Product::query()->create([
            'shop_product_id' => (int) $row['id'],
            'site_category_id' => $siteCategoryId,
            'slug' => Product::uniqueSlug((string) $row['name']),
            'is_visible' => true,
            'sort_order' => 0,
            ...$this->shopFields($row),
        ]);

        Brand::syncFromProducts();

        return $product;
    }

    /**
     * Refresh the given products (or all) from the shop.
     *
     * @param  Collection<int, Product>|null  $products
     * @return int number of products refreshed
     */
    public function refresh(?Collection $products = null): int
    {
        $products ??= Product::query()->get();

        if ($products->isEmpty()) {
            return 0;
        }

        (new EloquentCollection($products->all()))->loadMissing('variants');

        $ids = $products->pluck('shop_product_id')
            ->merge($products->flatMap(fn (Product $product) => $product->variants->pluck('shop_product_id')))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $rows = $this->api->lookup($ids);

        foreach ($products as $product) {
            $row = $rows[(int) $product->shop_product_id] ?? null;

            if ($row === null) {
                // Deleted or switched off in the shop: hide from the website.
                $product->update(['in_shop' => false, 'stock' => 0, 'shop_stock' => 0, 'synced_at' => now()]);

                continue;
            }

            $wasOut = ! $product->inStock();
            $product->update($this->shopFields($row));
            $this->refreshVariants($product, $rows);

            // Came back in stock: tell the people who asked (SMS if switched on, else staff calls them).
            if ($wasOut && $product->inStock()) {
                $this->backInStock($product);
            }
        }

        Brand::syncFromProducts();

        return $products->count();
    }

    /**
     * Stock and price of choices linked to their own shop product, then the product's total stock.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function refreshVariants(Product $product, array $rows): void
    {
        if ($product->variants->isEmpty()) {
            return;
        }

        foreach ($product->variants as $variant) {
            if (! $variant->shop_product_id) {
                continue;
            }

            $row = $rows[(int) $variant->shop_product_id] ?? null;
            $variant->update($row === null
                ? ['stock' => 0]
                : ['shop_name' => (string) $row['name'], 'shop_price' => (float) ($row['price'] ?? 0), 'stock' => max(0, (float) ($row['stock'] ?? 0))]);
        }

        $product->recalculateStock();
    }

    private function backInStock(Product $product): void
    {
        $alerts = StockAlert::query()
            ->where('product_id', $product->id)
            ->whereNull('notified_at')
            ->whereNull('back_in_stock_at')
            ->get();

        foreach ($alerts as $alert) {
            $sent = app(SmsService::class)->backInStock($alert->phone, $product);
            $alert->update(['back_in_stock_at' => now(), 'notified_at' => $sent ? now() : null]);
        }
    }

    /**
     * Refresh quietly; if the shop can't be reached, keep the last known data.
     *
     * @param  Collection<int, Product>  $products
     */
    public function refreshQuietly(Collection $products): bool
    {
        try {
            $this->refresh($products);

            return true;
        } catch (ShopApiException $e) {
            report($e);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function shopFields(array $row): array
    {
        return [
            'sku' => $row['sku'] ?? null,
            'shop_name' => (string) $row['name'],
            'category_id' => $row['category']['id'] ?? null,
            'category_name' => $row['category']['name'] ?? null,
            'category_name_bn' => $row['category']['name_bn'] ?? null,
            'brand' => $row['brand'] ?? null,
            'compatible_models' => $row['compatible_models'] ?? null,
            'warranty_days' => $row['warranty_days'] ?? null,
            'unit' => $row['unit'] ?? null,
            'shop_price' => (float) ($row['price'] ?? 0),
            'stock' => max(0, (float) ($row['stock'] ?? 0)),
            'shop_stock' => max(0, (float) ($row['stock'] ?? 0)),
            'shop_image_url' => $row['image_url'] ?? null,
            'in_shop' => true,
            'synced_at' => now(),
        ];
    }
}
