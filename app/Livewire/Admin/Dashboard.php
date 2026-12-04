<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\ShopApiException;
use App\Models\Order;
use App\Models\Product;
use App\Services\ShopApi;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin')]
class Dashboard extends Component
{
    public ?string $shopStatus = null;

    public bool $shopOk = false;

    public function checkShop(ShopApi $api): void
    {
        try {
            $info = $api->ping();
            $this->shopOk = true;
            $this->shopStatus = __('Connected to :shop (branch: :branch)', ['shop' => $info['shop_name'] ?? '—', 'branch' => $info['branch']['name'] ?? '—']);
        } catch (ShopApiException $e) {
            $this->shopOk = false;
            $this->shopStatus = $e->getMessage();
        }
    }

    public function render(): View
    {
        $delivered = Order::query()->where('status', OrderStatus::Delivered);

        $user = auth()->user();

        return view('livewire.admin.dashboard', [
            'canOrders' => $user->canUse('orders'),
            'canProducts' => $user->canUse('products'),
            'canSales' => $user->canUse('sales'),
            'pending' => Order::query()->where('status', OrderStatus::Pending)->count(),
            'open' => Order::query()->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped])->count(),
            'todaySales' => (float) (clone $delivered)->whereDate('delivered_at', today())->sum('total'),
            'monthSales' => (float) (clone $delivered)->where('delivered_at', '>=', now()->startOfMonth())->sum('total'),
            'productsOnline' => Product::query()->where('is_visible', true)->where('in_shop', true)->count(),
            'outOfStock' => Product::query()->where('is_visible', true)->where('stock', '<', 1)->count(),
            'syncErrors' => Order::query()->where('status', OrderStatus::Delivered)->whereNull('shop_synced_at')->count(),
            'paymentChecks' => Order::query()->whereIn('payment_method', ['bkash', 'nagad'])->whereNull('payment_verified_at')->where('status', '!=', OrderStatus::Cancelled)->count(),
            'recent' => Order::query()->latest('id')->take(8)->get(),
        ])->title(__('Dashboard'));
    }
}
