<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\BlockedPhone;
use App\Models\Order;
use App\Services\FraudCheck;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin')]
class OrderShow extends Component
{
    use RequiresArea;

    public Order $order;

    public string $adminNote = '';

    public string $cancelReason = '';

    public bool $confirmCancel = false;

    public function mount(Order $order): void
    {
        $this->order = $order;
        $this->adminNote = (string) $order->admin_note;
    }

    public function moveTo(string $status, OrderService $orders): void
    {
        $to = OrderStatus::from($status);

        if ($to === OrderStatus::Cancelled && ! $this->confirmCancel) {
            $this->confirmCancel = true;

            return;
        }

        $this->order = $orders->changeStatus($this->order, $to, $this->cancelReason);
        $this->confirmCancel = false;

        if ($to === OrderStatus::Delivered) {
            $this->order->shop_synced_at
                ? session()->flash('ok', __('Delivered. Saved in the shop software as :invoice and stock updated.', ['invoice' => $this->order->shop_invoice_no]))
                : session()->flash('ok', __('Delivered. But it could not be saved in the shop software yet — see below.'));
        } else {
            session()->flash('ok', __('Order is now “:status”.', ['status' => $to->label()]));
        }

        $this->redirectRoute('admin.orders.show', $this->order);
    }

    public function verifyPayment(OrderService $orders): void
    {
        $orders->verifyPayment($this->order);
        $this->order->refresh();
        session()->flash('ok', __('Payment marked as received.'));
        $this->redirectRoute('admin.orders.show', $this->order);
    }

    public function sendToShop(OrderService $orders): void
    {
        $orders->sendToShop($this->order);
        $this->order->refresh();
    }

    /**
     * Block or unblock this mobile number from ordering again.
     */
    public function toggleBlock(): void
    {
        $blocked = BlockedPhone::query()->where('phone', $this->order->phone)->first();

        if ($blocked) {
            $blocked->delete();

            return;
        }

        BlockedPhone::query()->create([
            'phone' => $this->order->phone,
            'reason' => __('Blocked from order :no', ['no' => $this->order->order_no]),
            'user_id' => auth()->id(),
        ]);
    }

    public function saveNote(): void
    {
        $this->validate(['adminNote' => 'nullable|string|max:1000']);
        $this->order->update(['admin_note' => $this->adminNote ?: null]);
        $this->dispatch('note-saved');
    }

    protected function area(): string
    {
        return 'orders';
    }

    public function render(): View
    {
        $this->order->load(['items.product.mainImage', 'logs.user']);

        return view('livewire.admin.order-show', [
            'risk' => app(FraudCheck::class)->forPhone($this->order->phone, $this->order->id),
        ])->title(__('Order :no', ['no' => $this->order->order_no]));
    }
}
