<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Website settings saved from the admin panel, with defaults in config/shop.php.
 */
class Settings
{
    private const CACHE_KEY = 'site-settings';

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        return config("shop.defaults.{$key}", $default);
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Value in the visitor's language: uses "<key>_bn" in Bangla when it is filled.
     */
    public function localized(string $key): mixed
    {
        if (app()->getLocale() === 'bn') {
            $bn = $this->all()[$key.'_bn'] ?? config("shop.defaults.{$key}_bn");

            if ($bn !== null && $bn !== '') {
                return $bn;
            }
        }

        return $this->get($key);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }

        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        if (! Schema::hasTable('settings')) {
            return $this->loaded = [];
        }

        return $this->loaded = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')->all(),
        );
    }
}
