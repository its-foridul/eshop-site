<?php

namespace App\Services;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\ShopApiException;
use App\Models\BlockedPhone;
use App\Models\CheckoutDraft;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Places online orders and moves them through their steps.
 * When an order is delivered it is sent to the shop software as a sale.
 */
class OrderService
{
    public function __construct(
        private Cart $cart,
        private CatalogSync $sync,
        private ShopApi $api,
        private CartPricing $pricing,
        private SmsService $sms,
    ) {}

    public function deliveryCharge(DeliveryMethod $method, ?string $area, float $subtotal): float
    {
        return $this->pricing->deliveryCharge($method, $area, $subtotal);
    }

    /**
     * Turn the cart into an order. Stock is checked again with the shop first.
     * Buy-together offers and a valid coupon are taken off the products total.
     *
     * @param  array{customer_name: string, phone: string, address?: string|null, delivery_method: string, delivery_area?: string|null, payment_method: string, transaction_ref?: string|null, payer_number?: string|null, customer_note?: string|null, coupon_code?: string|null}  $data
     */
    public function place(array $data): Order
    {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
        }

        // Fresh stock and price from the shop (keeps the last known data if the shop is offline).
        $this->sync->refreshQuietly($lines->pluck('product')->unique('id')->values());
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('Sorry, the items in your cart are no longer available.')]);
        }

        foreach ($lines as $line) {
            if ($line['quantity'] > $line['max']) {
                throw ValidationException::withMessages(['cart' => $line['max'] > 0
                    ? __('Only :qty of “:name” left in stock. Please update your cart.', ['qty' => $line['max'], 'name' => $line['name']])
                    : __('“:name” is out of stock. Please remove it from your cart.', ['name' => $line['name']])]);
            }
        }

        // Choices that share one shop product share its stock too.
        foreach ($lines->groupBy(fn (array $line) => $this->shopProductIdOf($line)) as $group) {
            $first = $group->first();
            $available = $first['variant'] ? $first['variant']->maxQuantity() : $first['product']->maxQuantity();

            if ($group->count() > 1 && $group->sum('quantity') > $available) {
                throw ValidationException::withMessages(['cart' => __('Only :qty of “:name” left in stock. Please update your cart.', ['qty' => $available, 'name' => $first['product']->displayName()])]);
            }
        }

        $delivery = DeliveryMethod::from($data['delivery_method']);
        $payment = PaymentMethod::from($data['payment_method']);
        $phone = $this->normalizePhone($data['phone']);

        if (BlockedPhone::isBlocked($phone)) {
            throw ValidationException::withMessages(['phone' => __('Sorry, we cannot take orders from this number. Please call us.')]);
        }
        $quote = $this->pricing->quote($lines, $data['coupon_code'] ?? null, $phone, $delivery, $data['delivery_area'] ?? null);

        if ($quote['coupon_problem']) {
            throw ValidationException::withMessages(['coupon_code' => $quote['coupon_problem']]);
        }

        $discountNote = collect($quote['bundles'])
            ->map(fn (array $offer) => __('Offer: :name', ['name' => $offer['bundle']->label()]).' (-'.money($offer['discount']).')')
            ->when($quote['coupon'], fn ($notes) => $notes->push(__('Coupon :code', ['code' => $quote['coupon']->code]).' (-'.money($quote['coupon_discount']).')'))
            ->implode(', ');

        $order = DB::transaction(function () use ($data, $lines, $delivery, $payment, $phone, $quote, $discountNote): Order {
            $subtotal = $quote['subtotal'];
            $deliveryCharge = $quote['delivery_charge'];
            $order = Order::query()->create([
                'status' => OrderStatus::Pending,
                'customer_name' => trim($data['customer_name']),
                'phone' => $phone,
                'address' => $delivery === DeliveryMethod::Delivery ? trim((string) ($data['address'] ?? '')) : null,
                'delivery_method' => $delivery,
                'delivery_area' => $delivery === DeliveryMethod::Delivery ? ($data['delivery_area'] ?? 'inside') : null,
                'payment_method' => $payment,
                'transaction_ref' => $payment->isMobile() ? strtoupper(trim((string) ($data['transaction_ref'] ?? ''))) : null,
                'payer_number' => $payment->isMobile() ? $this->normalizePhone((string) ($data['payer_number'] ?? '')) ?: null : null,
                'subtotal' => $subtotal,
                'delivery_charge' => $deliveryCharge,
                'coupon_code' => $quote['coupon']?->code,
                'discount' => $quote['discount'],
                'discount_note' => $discountNote !== '' ? mb_substr($discountNote, 0, 255) : null,
                'total' => $quote['total'],
                'customer_note' => $data['customer_note'] ?? null,
            ]);

            $quote['coupon']?->increment('used_count');

            $order->update(['order_no' => config('shop.order_prefix').str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'variant_id' => $line['variant']?->id,
                    'shop_product_id' => $this->shopProductIdOf($line),
                    'name' => $line['name'],
                    'variant_label' => $line['variant']?->label(),
                    'unit_price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['total'],
                ]);
            }

            return $order;
        });

        $this->cart->clear();

        // The customer finished: their unfinished-checkout record now points to the order.
        CheckoutDraft::query()->where('session_id', session()->getId())->update(['order_id' => $order->id]);

        $this->sms->forOrder($order, 'order_placed');
        $this->sms->newOrderToAdmin($order);

        return $order;
    }

    /**
     * Move the order to its next step. Delivered orders are sent to the shop.
     */
    public function changeStatus(Order $order, OrderStatus $to, ?string $reason = null): Order
    {
        if (! in_array($to, $order->status->nextSteps($order->isPickup()), true)) {
            throw ValidationException::withMessages(['status' => __('This order cannot be moved to “:status”.', ['status' => $to->label()])]);
        }

        if ($to === OrderStatus::Delivered && $order->awaitingPaymentCheck()) {
            throw ValidationException::withMessages(['status' => __('Check the bKash/Nagad payment (TrxID) before marking as delivered.')]);
        }

        $column = match ($to) {
            OrderStatus::Confirmed => 'confirmed_at',
            OrderStatus::Packed => 'packed_at',
            OrderStatus::Shipped => 'shipped_at',
            OrderStatus::Delivered => 'delivered_at',
            OrderStatus::Cancelled => 'cancelled_at',
            OrderStatus::Pending => null,
        };

        $order->update(array_filter([
            'status' => $to,
            $column => now(),
            'cancel_reason' => $to === OrderStatus::Cancelled ? ($reason ?: null) : null,
        ], fn ($value) => $value !== null));

        $this->log($order, $to->value, $to === OrderStatus::Cancelled ? $reason : null);

        // A cancelled order gives its coupon use back.
        if ($to === OrderStatus::Cancelled && $order->coupon_code) {
            Coupon::query()->where('code', $order->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
        }

        // SMS to the customer for this step (only the steps switched on in Settings).
        $this->sms->forOrder($order, match ($to) {
            OrderStatus::Confirmed => 'order_confirmed',
            OrderStatus::Shipped => 'order_shipped',
            OrderStatus::Delivered => 'order_delivered',
            OrderStatus::Cancelled => 'order_cancelled',
            default => 'none',
        });

        if ($to === OrderStatus::Delivered) {
            $this->sendToShop($order);
        }

        return $order->refresh();
    }

    public function verifyPayment(Order $order): void
    {
        $order->update(['payment_verified_at' => now()]);
        $this->log($order, 'payment_verified', $order->transaction_ref);
    }

    /**
     * Note who did what to the order (shown on the order page).
     */
    private function log(Order $order, string $action, ?string $note = null): void
    {
        $order->logs()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'note' => $note ? mb_substr($note, 0, 255) : null,
        ]);
    }

    /**
     * Save the delivered order as a sale in the shop. A failure is stored so staff can retry.
     */
    public function sendToShop(Order $order): bool
    {
        if ($order->status !== OrderStatus::Delivered || $order->shop_synced_at) {
            return (bool) $order->shop_synced_at;
        }

        try {
            $result = $this->api->createSale($order);
        } catch (ShopApiException $e) {
            $order->update(['shop_sync_error' => $e->getMessage()]);

            return false;
        }

        $order->update([
            'shop_invoice_no' => $result['invoice_no'] ?? null,
            'shop_synced_at' => now(),
            'shop_sync_error' => null,
        ]);

        $this->log($order, 'sent_to_shop', $order->shop_invoice_no);

        return true;
    }

    /**
     * 8801712345678 / +880 1712-345678 → 01712345678
     */
    /**
     * The shop software product a cart line is sold from.
     *
     * @param  array{product: Product, variant: ProductVariant|null}  $line
     */
    private function shopProductIdOf(array $line): int
    {
        return $line['variant'] ? $line['variant']->shopProductId() : (int) $line['product']->shop_product_id;
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }
}
