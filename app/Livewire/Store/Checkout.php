<?php

namespace App\Livewire\Store;

use App\Enums\DeliveryMethod;
use App\Enums\PaymentMethod;
use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::store')]
class Checkout extends Component
{
    public string $customer_name = '';

    public string $phone = '';

    public string $delivery_method = '';

    public string $delivery_area = 'inside';

    public string $address = '';

    public string $payment_method = '';

    public string $transaction_ref = '';

    public string $payer_number = '';

    public string $customer_note = '';

    public function mount(Cart $cart): void
    {
        if ($cart->isEmpty()) {
            $this->redirectRoute('cart');

            return;
        }

        $this->delivery_method = $this->deliveryOptions()[0]->value ?? '';
        $this->payment_method = $this->paymentOptions()[0]->value ?? '';
    }

    /**
     * @return list<DeliveryMethod>
     */
    public function deliveryOptions(): array
    {
        return array_values(array_filter([
            settings()->bool('delivery_enabled') ? DeliveryMethod::Delivery : null,
            settings()->bool('pickup_enabled') ? DeliveryMethod::Pickup : null,
        ]));
    }

    /**
     * @return list<PaymentMethod>
     */
    public function paymentOptions(): array
    {
        return array_values(array_filter([
            settings()->bool('cod_enabled') ? PaymentMethod::Cod : null,
            settings()->get('bkash_number') ? PaymentMethod::Bkash : null,
            settings()->get('nagad_number') ? PaymentMethod::Nagad : null,
        ]));
    }

    /**
     * Change the quantity of a cart line from the checkout summary (kept within stock).
     */
    public function setQuantity(int $productId, int $quantity, Cart $cart): void
    {
        $line = $cart->lines()->firstWhere('product.id', $productId);

        if ($line) {
            $cart->set($productId, max(1, min($quantity, max(1, $line['product']->maxQuantity()))));
            $this->dispatch('cart-updated');
        }
    }

    public function remove(int $productId, Cart $cart): void
    {
        $cart->remove($productId);
        $this->dispatch('cart-updated');

        if ($cart->isEmpty()) {
            $this->redirectRoute('cart');
        }
    }

    public function placeOrder(OrderService $orders): void
    {
        $key = 'checkout|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['cart' => __('Too many orders. Please try again in a few minutes.')]);
        }

        $isMobile = PaymentMethod::tryFrom($this->payment_method)?->isMobile() ?? false;

        // "+880 1711-000000" → "01711000000"
        $this->phone = $orders->normalizePhone($this->phone);
        $this->payer_number = $orders->normalizePhone($this->payer_number);

        $data = $this->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'delivery_method' => ['required', Rule::in(array_map(fn ($o) => $o->value, $this->deliveryOptions()))],
            'delivery_area' => ['required_if:delivery_method,delivery', 'nullable', Rule::in(['inside', 'outside'])],
            'address' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(array_map(fn ($o) => $o->value, $this->paymentOptions()))],
            'transaction_ref' => [Rule::requiredIf($isMobile), 'nullable', 'string', 'min:6', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
            'payer_number' => [Rule::requiredIf($isMobile), 'nullable', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ], [
            'phone.regex' => __('Enter a valid mobile number, like 01712345678.'),
            'payer_number.regex' => __('Enter a valid mobile number, like 01712345678.'),
            'transaction_ref.regex' => __('TrxID has only letters and numbers.'),
        ], [
            'customer_name' => __('Name'),
            'phone' => __('Mobile number'),
            'address' => __('Full address'),
            'transaction_ref' => __('Transaction ID (TrxID)'),
            'payer_number' => __('Number you sent from'),
        ]);

        RateLimiter::hit($key, 600);

        $order = $orders->place($data);

        session()->push('my_orders', $order->order_no);
        $this->dispatch('cart-updated');
        $this->redirectRoute('order.placed', ['orderNo' => $order->order_no]);
    }

    public function render(Cart $cart, OrderService $orders): View
    {
        $lines = $cart->lines();
        $subtotal = round($lines->sum('total'), 2);
        $deliveryCharge = $this->delivery_method
            ? $orders->deliveryCharge(DeliveryMethod::from($this->delivery_method), $this->delivery_area, $subtotal)
            : 0.0;

        return view('livewire.store.checkout', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'deliveryCharge' => $deliveryCharge,
            'total' => round($subtotal + $deliveryCharge, 2),
            'deliveryOptions' => $this->deliveryOptions(),
            'paymentOptions' => $this->paymentOptions(),
        ])->title(__('Checkout'))->layoutData([
            'pixelEvent' => ['InitiateCheckout', ['value' => $subtotal, 'currency' => 'BDT', 'num_items' => $lines->sum('quantity')]],
        ]);
    }
}
