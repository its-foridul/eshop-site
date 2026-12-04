<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
class OrderIndex extends Component
{
    use RequiresArea, WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    protected function area(): string
    {
        return 'orders';
    }

    public function render(): View
    {
        $search = trim($this->search);

        $orders = Order::query()
            ->when($this->status === 'open', fn ($q) => $q->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped]))
            ->when($this->status === 'payment', fn ($q) => $q->whereIn('payment_method', ['bkash', 'nagad'])->whereNull('payment_verified_at')->where('status', '!=', OrderStatus::Cancelled))
            ->when($this->status === 'not_synced', fn ($q) => $q->where('status', OrderStatus::Delivered)->whereNull('shop_synced_at'))
            ->when(OrderStatus::tryFrom($this->status), fn ($q, $status) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('order_no', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhere('transaction_ref', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(25);

        $tabs = [
            '' => __('All'),
            'pending' => OrderStatus::Pending->label(),
            'open' => __('In progress'),
            'payment' => __('bKash/Nagad to check'),
            'delivered' => OrderStatus::Delivered->label(),
            'cancelled' => OrderStatus::Cancelled->label(),
            'not_synced' => __('Not in shop'),
        ];

        return view('livewire.admin.order-index', compact('orders', 'tabs'))->title(__('Orders'));
    }
}
