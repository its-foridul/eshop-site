<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * A shop product picked for the website.
 */
#[Fillable(['shop_product_id', 'site_category_id', 'slug', 'sku', 'shop_name', 'name', 'name_bn', 'description', 'description_bn', 'category_id', 'category_name', 'category_name_bn', 'brand', 'compatible_models', 'extra_models', 'warranty_days', 'unit', 'shop_price', 'online_price', 'compare_price', 'stock', 'shop_image_url', 'is_visible', 'is_featured', 'in_shop', 'sort_order', 'synced_at'])]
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
            'stock' => 'decimal:3',
            'warranty_days' => 'integer',
            'is_visible' => 'boolean',
            'is_featured' => 'boolean',
            'in_shop' => 'boolean',
            'synced_at' => 'datetime',
        ];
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
        return $this->compare_price && (float) $this->compare_price > $this->price()
            ? round((float) $this->compare_price - $this->price(), 2)
            : 0.0;
    }

    /**
     * Price the customer pays: the online price if set, else the shop price.
     */
    public function price(): float
    {
        return (float) ($this->online_price ?? $this->shop_price);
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
