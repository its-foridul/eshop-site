<?php

namespace App\Livewire\Store;

use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use App\Services\CustomerAuth;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * "My account": log in with the code sent by SMS, see past orders and order again.
 */
#[Layout('layouts::store')]
class Account extends Component
{
    public string $phone = '';

    public string $code = '';

    public bool $codeSent = false;

    public function sendCode(CustomerAuth $auth, OrderService $orders): void
    {
        $this->phone = $orders->normalizePhone($this->phone);
        $this->validate(['phone' => ['required', 'regex:/^01[3-9]\d{8}$/']], [
            'phone.regex' => __('Enter a valid mobile number, like 01712345678.'),
        ], ['phone' => __('Mobile number')]);

        $auth->sendCode($this->phone);
        $this->codeSent = true;
    }

    public function verify(CustomerAuth $auth): void
    {
        $this->validate(['code' => ['required', 'digits:6']], [], ['code' => __('Code')]);
        $auth->verify($this->phone, $this->code);
        $this->reset('code', 'codeSent');
    }

    public function logout(CustomerAuth $auth): void
    {
        $auth->logout();
        $this->reset();
    }

    /**
     * Put the products of a past order back in the cart (those still sold and in stock).
     */
    public function reorder(int $orderId, CustomerAuth $auth, Cart $cart): void
    {
        $order = Order::query()->with('items')->where('phone', $auth->phone())->findOrFail($orderId);
        $added = 0;

        foreach ($order->items as $item) {
            $product = $item->product_id ? Product::query()->onSite()->with('variants')->find($item->product_id) : null;

            if (! $product) {
                continue;
            }

            // A product with choices goes back in with the same choice (if still sold).
            $variant = $product->hasVariants() ? $product->activeVariants()->firstWhere('id', $item->variant_id) : null;
            $max = $variant ? $variant->maxQuantity() : ($product->hasVariants() ? 0 : $product->maxQuantity());

            if ($max >= 1) {
                $cart->set(Cart::keyFor($product, $variant), min($item->quantity, $max));
                $added++;
            }
        }

        $this->dispatch('cart-updated');

        if ($added === 0) {
            $this->dispatch('added-to-cart', message: __('Sorry, these products are not available now.'));

            return;
        }

        $this->redirectRoute('cart');
    }

    public function render(CustomerAuth $auth): View
    {
        return view('livewire.store.account', [
            'available' => $auth->isAvailable(),
            'loggedIn' => $auth->check(),
            'customerPhone' => $auth->phone(),
            'orders' => $auth->check()
                ? Order::query()->with('items')->where('phone', $auth->phone())->latest('id')->limit(50)->get()
                : collect(),
            'details' => $auth->savedDetails(),
        ])->title(__('My account'));
    }
}
