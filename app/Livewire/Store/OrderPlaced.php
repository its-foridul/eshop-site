<?php

namespace App\Livewire\Store;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::store')]
class OrderPlaced extends Component
{
    public Order $order;

    public function mount(string $orderNo): void
    {
        // Only the visitor who placed the order sees this page.
        abort_unless(in_array($orderNo, (array) session('my_orders', []), true), 404);

        $this->order = Order::query()->with('items')->where('order_no', $orderNo)->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.store.order-placed')->title(__('Thank you!'))->layoutData([
            'pixelEvent' => ['Purchase', [
                'value' => (float) $this->order->total,
                'currency' => 'BDT',
                'content_ids' => $this->order->items->map(fn ($item) => (string) $item->shop_product_id)->all(),
                'content_type' => 'product',
                'num_items' => $this->order->items->sum('quantity'),
            ]],
        ]);
    }
}
