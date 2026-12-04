<?php

use App\Exceptions\ShopApiException;
use App\Models\Order;
use App\Models\User;
use App\Services\CatalogSync;
use App\Services\OrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
 * Bring price and stock from the shop software, and retry delivered orders
 * that could not be sent to the shop earlier.
 */
Artisan::command('shop:sync', function (CatalogSync $sync, OrderService $orders) {
    try {
        $count = $sync->refresh();
        $this->info("Updated {$count} product(s) from the shop.");
    } catch (ShopApiException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $pending = Order::query()->where('status', 'delivered')->whereNull('shop_synced_at')->get();

    foreach ($pending as $order) {
        $orders->sendToShop($order)
            ? $this->info("{$order->order_no} saved in the shop.")
            : $this->warn("{$order->order_no}: {$order->fresh()->shop_sync_error}");
    }

    return 0;
})->purpose('Update price and stock from the shop software');

Artisan::command('shop:admin {email} {--name=Admin}', function (string $email) {
    $password = $this->secret('Password (min 8 characters)');

    if (strlen((string) $password) < 8) {
        $this->error('Password is too short.');

        return 1;
    }

    User::query()->updateOrCreate(['email' => $email], ['name' => $this->option('name'), 'password' => $password, 'role' => 'owner', 'is_active' => true]);
    $this->info("Admin {$email} is ready.");

    return 0;
})->purpose('Create an admin login or reset its password');

Schedule::command('shop:sync')->everyTenMinutes()->withoutOverlapping()->appendOutputTo(storage_path('logs/shop-sync.log'));
