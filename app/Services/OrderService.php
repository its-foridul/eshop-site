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
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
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
     * Staff change an order after talking to the customer: products, quantities, prices,
     * customer details and charges. Stock is only checked where more pieces are asked for,
     * because shop stock goes down when the order is delivered, not before.
     *
     * @param  array{customer_name: string, phone: string, address?: string|null, delivery_method: string, delivery_area?: string|null, delivery_charge: float|int|string, discount: float|int|string}  $data
     * @param  list<array{product_id: int|null, variant_id: int|null, shop_product_id: int, name: string, variant_label: string|null, unit_price: float|int|string, quantity: int|string}>  $lines
     */
    public function edit(Order $order, array $data, array $lines): Order
    {
        if (! $order->canBeEdited()) {
            throw ValidationException::withMessages(['edit' => __('This order can no longer be changed.')]);
        }

        $lines = collect($lines)
            ->map(fn (array $line) => [...$line, 'quantity' => (int) $line['quantity'], 'unit_price' => round((float) $line['unit_price'], 2)])
            ->filter(fn (array $line) => $line['quantity'] > 0)
            ->values();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => __('An order needs at least one product.')]);
        }

        $this->checkStockForEdit($order, $lines);

        $delivery = DeliveryMethod::from($data['delivery_method']);
        $subtotal = round($lines->sum(fn (array $line) => $line['unit_price'] * $line['quantity']), 2);
        $deliveryCharge = $delivery === DeliveryMethod::Pickup ? 0.0 : round((float) $data['delivery_charge'], 2);
        $discount = round((float) $data['discount'], 2);

        if ($discount > $subtotal + $deliveryCharge) {
            throw ValidationException::withMessages(['discount' => __('The discount cannot be more than the total.')]);
        }

        $before = $order->replicate();
        $oldItems = $order->items()->get();

        DB::transaction(function () use ($order, $data, $lines, $delivery, $subtotal, $deliveryCharge, $discount): void {
            $order->update([
                'customer_name' => trim($data['customer_name']),
                'phone' => $this->normalizePhone($data['phone']),
                'address' => $delivery === DeliveryMethod::Delivery ? trim((string) ($data['address'] ?? '')) : null,
                'delivery_method' => $delivery,
                'delivery_area' => $delivery === DeliveryMethod::Delivery ? ($data['delivery_area'] ?? 'inside') : null,
                'subtotal' => $subtotal,
                'delivery_charge' => $deliveryCharge,
                'discount' => $discount,
                'discount_note' => $discount != (float) $order->discount
                    ? ($discount > 0 ? __('Discount set by staff') : null)
                    : $order->discount_note,
                'total' => round($subtotal + $deliveryCharge - $discount, 2),
            ]);

            $order->items()->delete();

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'],
                    'shop_product_id' => $line['shop_product_id'],
                    'name' => $line['name'],
                    'variant_label' => $line['variant_label'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => round($line['unit_price'] * $line['quantity'], 2),
                ]);
            }
        });

        foreach ($this->describeChanges($before, $order, $oldItems, $lines) as $change) {
            $this->log($order, 'edited', $change);
        }

        return $order->refresh();
    }

    /**
     * Only lines that ask for more pieces than before are checked against the shop's stock.
     *
     * @param  Collection<int, array<string, mixed>>  $lines
     */
    private function checkStockForEdit(Order $order, Collection $lines): void
    {
        $before = $order->items()->get()->groupBy('shop_product_id')->map(fn ($items) => (int) $items->sum('quantity'));
        $grown = $lines->groupBy('shop_product_id')
            ->filter(fn ($group, $shopId) => $group->sum('quantity') > ($before[$shopId] ?? 0));

        if ($grown->isEmpty()) {
            return;
        }

        $products = Product::query()->whereIn('id', $grown->flatten(1)->pluck('product_id')->filter()->unique())->get();
        $this->sync->refreshQuietly($products);

        foreach ($grown as $group) {
            $first = $group->first();
            $variant = $first['variant_id'] ? ProductVariant::query()->find($first['variant_id']) : null;
            $product = $variant?->product ?? Product::query()->find($first['product_id']);
            $available = $variant ? $variant->maxQuantity() : (int) ($product?->maxQuantity() ?? 0);
            $wanted = (int) $group->sum('quantity');

            if ($wanted > $available) {
                throw ValidationException::withMessages(['lines' => $available > 0
                    ? __('Only :qty of “:name” left in stock.', ['qty' => bn_digits($available), 'name' => $first['name']])
                    : __('“:name” is out of stock.', ['name' => $first['name']])]);
            }
        }
    }

    /**
     * One short line per change, for the order history.
     *
     * @param  EloquentCollection<int, OrderItem>  $oldItems
     * @param  Collection<int, array<string, mixed>>  $lines
     * @return list<string>
     */
    private function describeChanges(Order $before, Order $after, EloquentCollection $oldItems, Collection $lines): array
    {
        $changes = [];
        $key = fn (int|string|null $productId, int|string|null $variantId, int|string $shopId): string => $productId.'-'.$variantId.'-'.$shopId;
        $old = $oldItems->keyBy(fn (OrderItem $item) => $key($item->product_id, $item->variant_id, $item->shop_product_id));
        $new = $lines->keyBy(fn (array $line) => $key($line['product_id'], $line['variant_id'], $line['shop_product_id']));

        foreach ($new as $k => $line) {
            $was = $old->get($k);

            if (! $was) {
                $changes[] = __('Added :name × :qty', ['name' => $line['name'], 'qty' => bn_digits($line['quantity'])]);

                continue;
            }

            if ($was->quantity !== $line['quantity']) {
                $changes[] = __(':name: quantity :from → :to', ['name' => $line['name'], 'from' => bn_digits($was->quantity), 'to' => bn_digits($line['quantity'])]);
            }

            if ((float) $was->unit_price !== (float) $line['unit_price']) {
                $changes[] = __(':name: price :from → :to', ['name' => $line['name'], 'from' => money($was->unit_price), 'to' => money($line['unit_price'])]);
            }
        }

        foreach ($old->diffKeys($new) as $item) {
            $changes[] = __('Removed :name', ['name' => $item->name]);
        }

        foreach (['customer_name' => __('Name'), 'phone' => __('Mobile number'), 'address' => __('Address')] as $field => $label) {
            if ((string) $before->{$field} !== (string) $after->{$field}) {
                $changes[] = $label.': '.($before->{$field} ?: '—').' → '.($after->{$field} ?: '—');
            }
        }

        if ($before->delivery_method !== $after->delivery_method || $before->delivery_area !== $after->delivery_area) {
            $changes[] = __('Delivery: :from → :to', ['from' => $this->deliveryText($before), 'to' => $this->deliveryText($after)]);
        }

        if ((float) $before->delivery_charge !== (float) $after->delivery_charge) {
            $changes[] = __('Delivery charge: :from → :to', ['from' => money($before->delivery_charge), 'to' => money($after->delivery_charge)]);
        }

        if ((float) $before->discount !== (float) $after->discount) {
            $changes[] = __('Discount: :from → :to', ['from' => money($before->discount), 'to' => money($after->discount)]);
        }

        if ((float) $before->total !== (float) $after->total) {
            $changes[] = __('Total: :from → :to', ['from' => money($before->total), 'to' => money($after->total)]);
        }

        return $changes;
    }

    private function deliveryText(Order $order): string
    {
        if ($order->isPickup()) {
            return $order->delivery_method->label();
        }

        return $order->delivery_area === 'outside' ? __('Outside Dhaka') : __('Inside Dhaka');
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
