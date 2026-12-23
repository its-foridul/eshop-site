<?php

namespace App\Livewire\Admin;

use App\Enums\DeliveryMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Change an order before it is packed: products, quantities, prices, customer details and charges.
 */
class OrderEditor extends Component
{
    use RequiresArea;

    public Order $order;

    /** @var list<array{product_id: int|null, variant_id: int|null, shop_product_id: int, name: string, variant_label: string|null, unit_price: string, quantity: int|string}> */
    public array $lines = [];

    public string $customerName = '';

    public string $phone = '';

    public string $address = '';

    public string $deliveryMethod = 'delivery';

    public string $deliveryArea = 'inside';

    public string $deliveryCharge = '0';

    public string $discount = '0';

    public string $search = '';

    public function mount(Order $order): void
    {
        $this->order = $order;
        $this->customerName = (string) $order->customer_name;
        $this->phone = (string) $order->phone;
        $this->address = (string) $order->address;
        $this->deliveryMethod = $order->delivery_method->value;
        $this->deliveryArea = $order->delivery_area ?: 'inside';
        $this->deliveryCharge = $this->plain($order->delivery_charge);
        $this->discount = $this->plain($order->discount);
        $this->lines = $order->items()->get()->map(fn (OrderItem $item) => [
            'product_id' => $item->product_id,
            'variant_id' => $item->variant_id,
            'shop_product_id' => (int) $item->shop_product_id,
            'name' => $item->name,
            'variant_label' => $item->variant_label,
            'unit_price' => $this->plain($item->unit_price),
            'quantity' => $item->quantity,
        ])->all();
    }

    public function addProduct(int $productId, ?int $variantId = null): void
    {
        $product = Product::query()->find($productId);

        if (! $product) {
            return;
        }

        $variant = $variantId ? $product->variants()->whereKey($variantId)->first() : null;

        foreach ($this->lines as $i => $line) {
            if ($line['product_id'] === $product->id && $line['variant_id'] === $variant?->id) {
                $this->lines[$i]['quantity'] = (int) $line['quantity'] + 1;
                $this->search = '';

                return;
            }
        }

        $this->lines[] = $this->lineFor($product, $variant);
        $this->search = '';
    }

    /**
     * Swap a line to another choice of the same product (e.g. Black → Blue).
     */
    public function changeVariant(int $index, int $variantId): void
    {
        $line = $this->lines[$index] ?? null;
        $variant = $line ? ProductVariant::query()->where('product_id', $line['product_id'])->whereKey($variantId)->first() : null;

        if ($variant) {
            $this->lines[$index] = [...$this->lineFor($variant->product, $variant), 'quantity' => $line['quantity']];
        }
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    /**
     * Delivery type or area changed: suggest the usual charge (staff can still type another).
     */
    public function updatedDeliveryMethod(): void
    {
        $this->suggestDeliveryCharge();
    }

    public function updatedDeliveryArea(): void
    {
        $this->suggestDeliveryCharge();
    }

    public function suggestDeliveryCharge(): void
    {
        $this->deliveryCharge = $this->plain(app(OrderService::class)->deliveryCharge(
            DeliveryMethod::from($this->deliveryMethod),
            $this->deliveryArea,
            $this->subtotal(),
        ));
    }

    public function save(OrderService $orders): void
    {
        $isDelivery = $this->deliveryMethod === DeliveryMethod::Delivery->value;

        $this->validate([
            'customerName' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'address' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:500'],
            'deliveryMethod' => ['required', 'in:delivery,pickup'],
            'deliveryArea' => ['required', 'in:inside,outside'],
            'deliveryCharge' => ['required', 'numeric', 'min:0', 'max:100000'],
            'discount' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ], [
            'phone.regex' => __('Write an 11-digit mobile number, e.g. 01712345678.'),
            'lines.required' => __('An order needs at least one product.'),
        ], [
            'customerName' => __('Name'),
            'phone' => __('Mobile number'),
            'address' => __('Address'),
            'deliveryCharge' => __('Delivery charge'),
            'discount' => __('Discount'),
            'lines.*.quantity' => __('Qty'),
            'lines.*.unit_price' => __('Price'),
        ]);

        $oldTotal = (float) $this->order->total;

        $order = $orders->edit($this->order, [
            'customer_name' => $this->customerName,
            'phone' => $this->phone,
            'address' => $this->address,
            'delivery_method' => $this->deliveryMethod,
            'delivery_area' => $this->deliveryArea,
            'delivery_charge' => $this->deliveryCharge,
            'discount' => $this->discount,
        ], $this->lines);

        $message = __('Order changes saved.');

        if ($order->payment_method->isMobile() && (float) $order->total !== $oldTotal) {
            $message .= ' '.__('The total changed from :from to :to. The customer paid by :method, so collect or return the difference.', [
                'from' => money($oldTotal), 'to' => money($order->total), 'method' => $order->payment_method->label(),
            ]);
        }

        session()->flash('ok', $message);
        $this->redirectRoute('admin.orders.show', $order);
    }

    public function subtotal(): float
    {
        return round(collect($this->lines)->sum(fn (array $line) => (float) $line['unit_price'] * (int) $line['quantity']), 2);
    }

    protected function area(): string
    {
        return 'orders';
    }

    /**
     * @return array{product_id: int, variant_id: int|null, shop_product_id: int, name: string, variant_label: string|null, unit_price: string, quantity: int}
     */
    private function lineFor(Product $product, ?ProductVariant $variant): array
    {
        return [
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'shop_product_id' => $variant ? $variant->shopProductId() : (int) $product->shop_product_id,
            'name' => $variant ? $variant->fullName() : $product->displayName(),
            'variant_label' => $variant?->label(),
            'unit_price' => $this->plain($variant ? $variant->price() : $product->price()),
            'quantity' => 1,
        ];
    }

    private function plain(float|int|string|null $amount): string
    {
        return rtrim(rtrim(number_format((float) $amount, 2, '.', ''), '0'), '.');
    }

    /**
     * Products matching the search box, with their choices.
     *
     * @return Collection<int, Product>
     */
    private function searchResults(): Collection
    {
        $term = trim($this->search);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        return Product::query()
            ->where('in_shop', true)
            ->where(fn (Builder $q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('name_bn', 'like', "%{$term}%")
                ->orWhere('shop_name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%"))
            ->with(['mainImage', 'variants' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('stock')
            ->limit(8)
            ->get();
    }

    public function render(): View
    {
        $productIds = collect($this->lines)->pluck('product_id')->filter()->unique();

        return view('livewire.admin.order-editor', [
            'results' => $this->searchResults(),
            'choices' => Product::query()->whereIn('id', $productIds)
                ->with(['variants' => fn ($q) => $q->where('is_active', true)])
                ->get()
                ->filter(fn (Product $product) => $product->variants->count() > 1)
                ->map(fn (Product $product) => $product->variants)
                ->all(),
            'subtotal' => $this->subtotal(),
        ]);
    }
}
