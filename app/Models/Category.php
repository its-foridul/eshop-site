<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Website category. Two levels: main category → sub-category.
 */
#[Fillable(['parent_id', 'name', 'name_bn', 'slug', 'image_path', 'sort_order', 'is_visible', 'show_in_menu', 'show_on_home'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'show_in_menu' => 'boolean',
            'show_on_home' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'site_category_id');
    }

    /**
     * @param  Builder<Category>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function label(): string
    {
        return app()->getLocale() === 'bn' ? ($this->name_bn ?: $this->name) : $this->name;
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    /**
     * This category and its sub-categories.
     *
     * @return list<int>
     */
    public function familyIds(): array
    {
        return [$this->id, ...$this->children()->pluck('id')->all()];
    }

    /**
     * Visible main categories with their visible sub-categories (for menus).
     * Loaded once per request; models are not put in the cache because
     * Laravel does not unserialize objects from the cache.
     *
     * @return Collection<int, Category>
     */
    public static function tree(): Collection
    {
        return once(fn () => static::query()
            ->whereNull('parent_id')
            ->where('is_visible', true)
            ->with(['children' => fn ($query) => $query->where('is_visible', true)])
            ->ordered()
            ->get());
    }

    /**
     * Main categories for the top menu (visible and switched on for the menu).
     *
     * @return Collection<int, Category>
     */
    public static function menu(): Collection
    {
        return static::tree()->where('show_in_menu', true)->values();
    }

    /**
     * Categories for the home page category board: any visible category
     * (main or sub) switched on for the home page.
     *
     * @return Collection<int, Category>
     */
    public static function homeTiles(int $limit = 16): Collection
    {
        return static::query()
            ->where('is_visible', true)
            ->where('show_on_home', true)
            ->orderByRaw('parent_id is not null')
            ->ordered()
            ->take($limit)
            ->get();
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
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
