<?php

use App\Http\Controllers\Admin\PrintController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PwaController;
use App\Livewire\Admin;
use App\Livewire\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
 * Customer website
 */
Route::livewire('/', Store\Home::class)->name('home');
Route::livewire('/shop', Store\Catalog::class)->name('shop');
Route::livewire('/category/{category:slug}', Store\Catalog::class)->name('category');
Route::livewire('/product/{product:slug}', Store\ProductPage::class)->name('product');
Route::livewire('/cart', Store\CartPage::class)->name('cart');
Route::livewire('/checkout', Store\Checkout::class)->name('checkout');
Route::livewire('/order/{orderNo}/thanks', Store\OrderPlaced::class)->name('order.placed');
Route::livewire('/track', Store\TrackOrder::class)->name('track');
Route::livewire('/account', Store\Account::class)->name('account');
Route::post('/locale', LocaleController::class)->name('locale');
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');

/*
 * Admin panel (shop owner / staff)
 */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::livewire('/login', Admin\Login::class)->name('login');
    });

    Route::middleware(['auth', 'active'])->group(function () {
        Route::livewire('/', Admin\Dashboard::class)->name('dashboard');
        Route::livewire('/account', Admin\MyAccount::class)->name('account');

        // Each page needs its area ticked for the staff member (the owner has all).
        Route::livewire('/orders', Admin\OrderIndex::class)->name('orders')->can('orders');
        Route::get('/orders/labels', [PrintController::class, 'labels'])->name('orders.labels')->can('orders');
        Route::get('/orders/{order}/invoice', [PrintController::class, 'invoice'])->name('orders.invoice')->can('orders');
        Route::livewire('/orders/{order}', Admin\OrderShow::class)->name('orders.show')->can('orders');
        Route::livewire('/products', Admin\ProductIndex::class)->name('products')->can('products');
        Route::livewire('/products/{product:id}/edit', Admin\ProductEdit::class)->name('products.edit')->can('products');
        Route::livewire('/categories', Admin\CategoryIndex::class)->name('categories')->can('categories');
        Route::livewire('/design', Admin\SiteDesign::class)->name('design')->can('design');
        Route::livewire('/offers', Admin\Offers::class)->name('offers')->can('marketing');
        Route::livewire('/follow-ups', Admin\FollowUps::class)->name('follow-ups')->can('orders');
        Route::livewire('/reports', Admin\Reports::class)->name('reports')->can('sales');
        Route::livewire('/settings', Admin\SiteSettings::class)->name('settings')->can('settings');
        Route::livewire('/staff', Admin\StaffIndex::class)->name('staff')->can('staff');

        Route::post('/logout', function () {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('admin.login');
        })->name('logout');
    });
});
