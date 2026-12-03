<?php

namespace App\Providers;

use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Model;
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

        // Phones and websites often save photos as AVIF; let the upload preview show them.
        config(['livewire.temporary_file_upload.preview_mimes' => [
            ...config('livewire.temporary_file_upload.preview_mimes', []),
            'avif',
        ]]);
    }
}
