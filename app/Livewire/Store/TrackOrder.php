<?php

namespace App\Livewire\Store;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::store')]
class TrackOrder extends Component
{
    #[Url(as: 'order', except: '')]
    public string $orderNo = '';

    #[Url(except: '')]
    public string $phone = '';

    public ?Order $order = null;

    public bool $searched = false;

    public function mount(): void
    {
        if ($this->orderNo !== '' && $this->phone !== '') {
            $this->find();
        }
    }

    public function find(): void
    {
        $this->validate([
            'orderNo' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ], [], ['orderNo' => __('Order number'), 'phone' => __('Mobile number')]);

        $key = 'track|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('orderNo', __('Too many tries. Please wait a minute.'));

            return;
        }

        RateLimiter::hit($key, 60);

        $number = strtoupper(trim($this->orderNo));

        if (ctype_digit($number)) {
            $number = config('shop.order_prefix').str_pad($number, 6, '0', STR_PAD_LEFT);
        }

        $this->order = Order::query()
            ->with('items')
            ->where('order_no', $number)
            ->where('phone', app(OrderService::class)->normalizePhone($this->phone))
            ->first();

        $this->searched = true;
    }

    public function render(): View
    {
        return view('livewire.store.track-order')->title(__('Track order'));
    }
}
