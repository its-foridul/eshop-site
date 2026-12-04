<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\CourierException;
use App\Models\Order;
use App\Services\SteadfastCourier;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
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

    /**
     * Send every packed home-delivery order to Steadfast in one go.
     */
    public function sendPackedToCourier(SteadfastCourier $courier): void
    {
        $sent = 0;
        $problems = [];

        $orders = Order::query()->where('status', OrderStatus::Packed)->where('delivery_method', 'delivery')->whereNull('courier_consignment_id')->orderBy('id')->get();

        foreach ($orders as $order) {
            try {
                $courier->book($order);
                $sent++;
            } catch (ValidationException $e) {
                $problems[] = $order->order_no.': '.collect($e->errors())->flatten()->first();
            } catch (CourierException $e) {
                $problems[] = $e->getMessage();

                break;
            }
        }

        session()->flash($problems ? 'error' : 'ok', trim(__(':count order(s) sent to Steadfast.', ['count' => bn_digits($sent)]).' '.implode(' · ', $problems)));
        $this->redirectRoute('admin.orders', ['status' => 'shipped']);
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

        return view('livewire.admin.order-index', [
            'orders' => $orders,
            'tabs' => $tabs,
            'packedForCourier' => Order::query()->where('status', OrderStatus::Packed)->where('delivery_method', 'delivery')->whereNull('courier_consignment_id')->count(),
            'courierReady' => app(SteadfastCourier::class)->isConfigured(),
        ])->title(__('Orders'));
    }
}
