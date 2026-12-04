<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Sits in the admin panel and checks every 20 seconds for new orders:
 * plays a sound and shows a message (and a desktop notification if allowed).
 */
class NewOrderAlert extends Component
{
    public int $lastSeenId = 0;

    public function mount(): void
    {
        $this->lastSeenId = (int) Order::query()->max('id');
    }

    public function check(): void
    {
        if (! auth()->user()?->canUse('orders')) {
            return;
        }

        $new = Order::query()->where('id', '>', $this->lastSeenId)->orderBy('id')->get(['id', 'order_no', 'customer_name', 'total']);

        if ($new->isEmpty()) {
            return;
        }

        $this->lastSeenId = (int) $new->last()->id;
        $latest = $new->last();

        $this->dispatch('new-order',
            count: $new->count(),
            title: $new->count() > 1
                ? __(':count new orders', ['count' => bn_digits($new->count())])
                : __('New order :no', ['no' => $latest->order_no]),
            body: $latest->customer_name.' · '.money($latest->total),
            url: route('admin.orders.show', $latest->id),
        );
    }

    public function render(): View
    {
        return view('livewire.admin.new-order-alert');
    }
}
