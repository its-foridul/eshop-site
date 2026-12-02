<?php

use App\Http\Controllers\LocaleController;
use App\Livewire\Admin;
use App\Livewire\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
 * Customer website
 */
Route::livewire('/', Store\Home::class)->name('home');
Route::livewire('/shop', Store\Catalog::class)->name('shop');
Route::livewire('/product/{product:slug}', Store\ProductPage::class)->name('product');
Route::livewire('/cart', Store\CartPage::class)->name('cart');
Route::livewire('/checkout', Store\Checkout::class)->name('checkout');
Route::livewire('/order/{orderNo}/thanks', Store\OrderPlaced::class)->name('order.placed');
Route::livewire('/track', Store\TrackOrder::class)->name('track');
Route::post('/locale', LocaleController::class)->name('locale');

/*
 * Admin panel (shop owner / staff)
 */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::livewire('/login', Admin\Login::class)->name('login');
    });

    Route::middleware('auth')->group(function () {
        Route::livewire('/', Admin\Dashboard::class)->name('dashboard');
        Route::livewire('/orders', Admin\OrderIndex::class)->name('orders');
        Route::livewire('/orders/{order}', Admin\OrderShow::class)->name('orders.show');
        Route::livewire('/products', Admin\ProductIndex::class)->name('products');
        Route::livewire('/products/{product:id}/edit', Admin\ProductEdit::class)->name('products.edit');
        Route::livewire('/settings', Admin\SiteSettings::class)->name('settings');

        Route::post('/logout', function () {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('admin.login');
        })->name('logout');
    });
});
