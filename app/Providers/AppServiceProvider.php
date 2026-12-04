<?php

namespace App\Providers;

use App\Enums\StaffRole;
use App\Models\User;
use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->singleton(Cart::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // One gate per admin area (orders, products, categories, design, settings, sales, staff).
        foreach ([...StaffRole::AREAS, 'staff'] as $area) {
            Gate::define($area, fn (User $user) => $user->canUse($area));
        }

        // Phones and websites often save photos as AVIF; let the upload preview show them.
        config(['livewire.temporary_file_upload.preview_mimes' => [
            ...config('livewire.temporary_file_upload.preview_mimes', []),
            'avif',
        ]]);
    }
}
