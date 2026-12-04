<?php

namespace App\Livewire\Store;

use App\Enums\DeliveryMethod;
use App\Enums\PaymentMethod;
use App\Models\CheckoutDraft;
use App\Services\Cart;
use App\Services\CartPricing;
use App\Services\CustomerAuth;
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

    /** What the customer typed in the coupon box. */
    public string $couponInput = '';

    /** Coupon that passed the check and is taken off the total. */
    public string $coupon_code = '';

    public function mount(Cart $cart): void
    {
        if ($cart->isEmpty()) {
            $this->redirectRoute('cart');

            return;
        }

        $this->delivery_method = $this->deliveryOptions()[0]->value ?? '';
        $this->payment_method = $this->paymentOptions()[0]->value ?? '';

        // Logged-in customer: fill in the details from their last order.
        $auth = app(CustomerAuth::class);

        if ($auth->check()) {
            $details = $auth->savedDetails();
            $this->phone = (string) $auth->phone();
            $this->customer_name = (string) $details['name'];
            $this->address = (string) $details['address'];
            $this->delivery_area = $details['area'] ?: $this->delivery_area;
        }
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

    public function applyCoupon(Cart $cart, CartPricing $pricing, OrderService $orders): void
    {
        $this->resetErrorBag('coupon_code');
        $code = strtoupper(trim($this->couponInput));

        if ($code === '') {
            return;
        }

        $quote = $pricing->quote($cart->lines(), $code, $orders->normalizePhone($this->phone) ?: null);

        if ($quote['coupon_problem']) {
            $this->addError('coupon_code', $quote['coupon_problem']);

            return;
        }

        $this->coupon_code = $code;
        $this->couponInput = $code;
    }

    public function removeCoupon(): void
    {
        $this->reset('coupon_code', 'couponInput');
        $this->resetErrorBag('coupon_code');
    }

    /**
     * Name, phone or address typed: keep an "unfinished checkout" so staff can call if the
     * customer leaves without ordering.
     */
    public function updated(string $property): void
    {
        $cart = app(Cart::class);
        $orders = app(OrderService::class);

        if (! in_array($property, ['phone', 'customer_name', 'address'], true)) {
            return;
        }

        $phone = $orders->normalizePhone($this->phone);

        if (! preg_match('/^01[3-9]\d{8}$/', $phone)) {
            return;
        }

        $lines = $cart->lines();

        if ($lines->isEmpty()) {
            return;
        }

        CheckoutDraft::query()->updateOrCreate(['session_id' => session()->getId()], [
            'customer_name' => mb_substr(trim($this->customer_name), 0, 100) ?: null,
            'phone' => $phone,
            'address' => mb_substr(trim($this->address), 0, 255) ?: null,
            'items' => $lines->map(fn (array $line) => [
                'product_id' => $line['product']->id,
                'name' => $line['product']->displayName(),
                'quantity' => $line['quantity'],
                'price' => $line['price'],
            ])->values()->all(),
            'subtotal' => round($lines->sum('total'), 2),
            'order_id' => null,
        ]);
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
            'coupon_code' => ['nullable', 'string', 'max:30'],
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

    public function render(Cart $cart, CartPricing $pricing, OrderService $orders): View
    {
        $lines = $cart->lines();
        $quote = $pricing->quote(
            $lines,
            $this->coupon_code ?: null,
            $orders->normalizePhone($this->phone) ?: null,
            DeliveryMethod::tryFrom($this->delivery_method),
            $this->delivery_area,
        );

        // A coupon that stopped working (cart changed below the minimum, etc.) is dropped with a message.
        if ($this->coupon_code !== '' && $quote['coupon_problem']) {
            $this->addError('coupon_code', $quote['coupon_problem']);
            $this->coupon_code = '';
        }

        return view('livewire.store.checkout', [
            'lines' => $lines,
            'quote' => $quote,
            'subtotal' => $quote['subtotal'],
            'deliveryCharge' => $quote['delivery_charge'],
            'total' => $quote['total'],
            'deliveryOptions' => $this->deliveryOptions(),
            'paymentOptions' => $this->paymentOptions(),
        ])->title(__('Checkout'))->layoutData([
            'pixelEvent' => ['InitiateCheckout', ['value' => $quote['total'], 'currency' => 'BDT', 'num_items' => $lines->sum('quantity')]],
        ]);
    }
}
