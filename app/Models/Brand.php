<?php

namespace App\Models;

use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A brand name used by products (from the shop software), with a logo for the website.
 */
#[Fillable(['name', 'slug', 'logo_path', 'sort_order', 'show_on_home'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'show_on_home' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/'.$this->logo_path) : null;
    }

    /**
     * Make sure every brand name used by a website product has a row (new brands appear by themselves).
     */
    public static function syncFromProducts(): void
    {
        $known = static::query()->pluck('name')->map(fn (string $name) => Str::lower($name))->all();

        Product::query()
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->pluck('brand')
            ->reject(fn (string $name) => in_array(Str::lower($name), $known, true))
            ->each(function (string $name) {
                static::query()->create(['name' => $name, 'slug' => static::uniqueSlug($name)]);
            });
    }

    /**
     * Brands for the home page row: switched on and with at least one product on the site.
     *
     * @return Collection<int, Brand>
     */
    public static function forHome(int $limit = 12): Collection
    {
        $withProducts = Product::query()->onSite()->whereNotNull('brand')->distinct()->pluck('brand')->map(fn ($name) => Str::lower($name))->all();

        return static::query()
            ->where('show_on_home', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(fn (Brand $brand) => in_array(Str::lower($brand->name), $withProducts, true))
            ->take($limit)
            ->values();
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'brand';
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
