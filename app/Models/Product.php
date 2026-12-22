<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A shop product picked for the website.
 */
#[Fillable(['shop_product_id', 'site_category_id', 'slug', 'sku', 'shop_name', 'name', 'name_bn', 'description', 'description_bn', 'category_id', 'category_name', 'category_name_bn', 'brand', 'compatible_models', 'extra_models', 'option_names', 'warranty_days', 'unit', 'shop_price', 'online_price', 'compare_price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'stock', 'shop_stock', 'shop_image_url', 'is_visible', 'is_featured', 'in_shop', 'sort_order', 'synced_at'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'shop_price' => 'decimal:2',
            'online_price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'stock' => 'decimal:3',
            'shop_stock' => 'decimal:3',
            'option_names' => 'array',
            'warranty_days' => 'integer',
            'is_visible' => 'boolean',
            'is_featured' => 'boolean',
            'in_shop' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Without choices, the website sells exactly the shop's stock.
        static::saving(function (Product $product) {
            if ($product->optionNames() === []) {
                $product->shop_stock = $product->stock;
            }
        });
    }

    /**
     * Names of the choices, e.g. ["Colour", "RAM/Storage"]; empty when the product has none.
     *
     * @return list<string>
     */
    public function optionNames(): array
    {
        return array_values(array_filter(array_map('trim', (array) $this->option_names), fn ($name) => $name !== ''));
    }

    /**
     * Does the customer have to pick a choice (colour, storage, …)?
     */
    public function hasVariants(): bool
    {
        return $this->optionNames() !== [];
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Details used by the shop filters (typed ones and ones copied from the choices).
     *
     * @return HasMany<ProductSpec, $this>
     */
    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Copy the values of the active choices (e.g. Colour: Black, Silver) into the filter details,
     * so customers can filter by them. Run after the choices change.
     */
    public function refreshChoiceSpecs(): void
    {
        $this->specs()->where('source', ProductSpec::SOURCE_VARIANT)->delete();

        $names = $this->optionNames();
        $rows = [];

        foreach ($this->variants()->where('is_active', true)->get() as $variant) {
            foreach ($names as $position => $name) {
                $value = trim((string) ($variant->values[$position] ?? ''));

                if ($value !== '') {
                    $rows[mb_strtolower($name.'|'.$value)] = ['name' => mb_substr($name, 0, 60), 'value' => mb_substr($value, 0, 120)];
                }
            }
        }

        $position = 1000;

        foreach ($rows as $row) {
            $this->specs()->create($row + ['source' => ProductSpec::SOURCE_VARIANT, 'sort_order' => $position++]);
        }
    }

    /**
     * Choices customers can pick, with this product set on each (no extra queries).
     *
     * @return Collection<int, ProductVariant>
     */
    public function activeVariants(): Collection
    {
        return $this->variants->where('is_active', true)->each->setRelation('product', $this)->values();
    }

    /**
     * The choice shown first: the first one in stock, else the first one.
     */
    public function defaultVariant(): ?ProductVariant
    {
        $variants = $this->activeVariants();

        return $variants->first(fn (ProductVariant $variant) => $variant->inStock()) ?? $variants->first();
    }

    /**
     * What the website can sell: the shop stock, or all choices together.
     * Choices that share the main shop product count its stock once.
     */
    public function recalculateStock(): void
    {
        if (! $this->hasVariants()) {
            $this->stock = $this->shop_stock;
        } else {
            $this->load('variants');
            $this->stock = $this->activeVariants()
                ->unique(fn (ProductVariant $variant) => $variant->shopProductId())
                ->sum(fn (ProductVariant $variant) => max(0, $variant->available()));
        }

        $this->saveQuietly();
    }

    /**
     * The website category (not the shop software's category).
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'site_category_id');
    }

    /**
     * Products in a website category or any of its sub-categories.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeInCategory(Builder $query, Category $category): void
    {
        $query->whereIn('site_category_id', $category->familyIds());
    }

    /**
     * Products that fit a phone model (shop "fits models" or the website's extra models).
     * "redmi note13" also finds "Redmi Note 13": spaces and case are ignored.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeFitsModel(Builder $query, string $model): void
    {
        $squeezed = str_replace(' ', '', mb_strtolower(trim($model)));

        $query->where(function (Builder $query) use ($squeezed) {
            foreach (['compatible_models', 'extra_models', 'name', 'shop_name'] as $column) {
                $query->orWhereRaw("REPLACE(LOWER(COALESCE({$column}, '')), ' ', '') LIKE ?", ["%{$squeezed}%"]);
            }
        });
    }

    /**
     * Phone models this product fits, as a clean list.
     *
     * @return list<string>
     */
    public function fitsModels(): array
    {
        return static::splitModels($this->compatible_models.','.$this->extra_models);
    }

    /**
     * @return list<string>
     */
    public static function splitModels(?string $text): array
    {
        $models = preg_split('/[,;\/|\n]+/u', (string) $text) ?: [];

        return array_values(array_unique(array_filter(array_map(fn ($model) => trim(preg_replace('/\s+/', ' ', $model)), $models), fn ($model) => mb_strlen($model) >= 2)));
    }

    /**
     * Every phone model named on visible products, for the model search suggestions.
     *
     * @return list<string>
     */
    public static function knownModels(): array
    {
        return once(function () {
            $models = static::query()->onSite()->get(['compatible_models', 'extra_models'])
                ->flatMap(fn (Product $product) => $product->fitsModels())
                ->unique(fn ($model) => mb_strtolower($model))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();

            return $models;
        });
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return BelongsToMany<Bundle, $this>
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class);
    }

    /**
     * Average of approved star ratings (load with withAvg/withCount for lists).
     *
     * @return array{average: float, count: int}
     */
    public function ratingSummary(): array
    {
        if (array_key_exists('reviews_avg_rating', $this->attributes)) {
            return ['average' => round((float) $this->reviews_avg_rating, 1), 'count' => (int) ($this->reviews_count ?? 0)];
        }

        $approved = $this->reviews()->where('is_approved', true);

        return ['average' => round((float) (clone $approved)->avg('rating'), 1), 'count' => (clone $approved)->count()];
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<ProductImage, $this>
     */
    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * Products customers can see.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeOnSite(Builder $query): void
    {
        $query->where('is_visible', true)->where('in_shop', true);

        if (! settings()->bool('show_out_of_stock')) {
            $query->where('stock', '>', 0);
        }
    }

    public function displayName(): string
    {
        $name = app()->getLocale() === 'bn' ? ($this->name_bn ?: $this->name) : $this->name;

        return $name ?: $this->shop_name;
    }

    public function displayDescription(): ?string
    {
        return app()->getLocale() === 'bn' ? ($this->description_bn ?: $this->description) : $this->description;
    }

    /**
     * Website category name (load the "category" relation first).
     */
    public function categoryLabel(): ?string
    {
        return $this->site_category_id && $this->relationLoaded('category') ? $this->category?->label() : null;
    }

    /**
     * Category name in the shop software (shown to staff only).
     */
    public function shopCategoryLabel(): ?string
    {
        return app()->getLocale() === 'bn' ? ($this->category_name_bn ?: $this->category_name) : $this->category_name;
    }

    /**
     * Money saved against the old (crossed out) price, or 0.
     */
    public function savedAmount(): float
    {
        $old = $this->oldPrice();

        return $old ? round($old - $this->price(), 2) : 0.0;
    }

    /**
     * Normal price: the online price if set, else the shop price.
     */
    public function regularPrice(): float
    {
        return (float) ($this->online_price ?? $this->shop_price);
    }

    /**
     * Is the flash sale price running right now?
     */
    public function isOnSale(): bool
    {
        return $this->sale_price !== null
            && (float) $this->sale_price < $this->regularPrice()
            && (! $this->sale_starts_at || $this->sale_starts_at->lte(now()))
            && (! $this->sale_ends_at || $this->sale_ends_at->gt(now()));
    }

    /**
     * Price the customer pays: the flash sale price while it runs, else the normal price.
     */
    public function price(): float
    {
        return $this->isOnSale() ? (float) $this->sale_price : $this->regularPrice();
    }

    /**
     * Crossed-out price shown next to the price, or null when there is none.
     */
    public function oldPrice(): ?float
    {
        $old = max((float) $this->compare_price, $this->isOnSale() ? $this->regularPrice() : 0);

        return $old > $this->price() ? $old : null;
    }

    /**
     * SQL for the price a customer pays now (for sorting and price filters).
     */
    public static function priceSql(): string
    {
        $now = now()->toDateTimeString();
        $regular = 'COALESCE(online_price, shop_price)';

        return "(CASE WHEN sale_price IS NOT NULL AND sale_price < {$regular}"
            ." AND (sale_starts_at IS NULL OR sale_starts_at <= '{$now}')"
            ." AND (sale_ends_at IS NULL OR sale_ends_at > '{$now}')"
            ." THEN sale_price ELSE {$regular} END)";
    }

    /**
     * Products whose flash sale is running now.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeOnSaleNow(Builder $query): void
    {
        $query->whereNotNull('sale_price')
            ->whereRaw('sale_price < COALESCE(online_price, shop_price)')
            ->where(fn (Builder $q) => $q->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>', now()));
    }

    public function inStock(): bool
    {
        return (float) $this->stock >= 1;
    }

    /**
     * Whole pieces available to order.
     */
    public function maxQuantity(): int
    {
        return max(0, (int) floor((float) $this->stock));
    }

    public function imageUrl(): ?string
    {
        if ($this->relationLoaded('images') && $this->images->isNotEmpty()) {
            return $this->images->first()->url();
        }

        if ($this->relationLoaded('mainImage') && $this->mainImage) {
            return $this->mainImage->url();
        }

        return $this->shop_image_url;
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $i = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
