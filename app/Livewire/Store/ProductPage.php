<?php

namespace App\Livewire\Store;

use App\Models\Bundle;
use App\Models\Product;
use App\Models\ProductSpec;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Services\Cart;
use App\Services\CatalogSync;
use App\Services\OrderService;
use App\Services\RecentlyViewed;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::store')]
class ProductPage extends Component
{
    use AddsToCart;

    public Product $product;

    public int $quantity = 1;

    /**
     * The chosen value of each option (colour, storage…), in option order.
     *
     * @var list<string>
     */
    public array $choice = [];

    public function mount(Product $product, CatalogSync $sync): void
    {
        abort_unless($product->is_visible && $product->in_shop, 404);

        // Fresh price and stock when the data is more than 5 minutes old.
        if (! $product->synced_at || $product->synced_at->lt(now()->subMinutes(5))) {
            $sync->refreshQuietly(collect([$product]));
            $product->refresh();
            abort_unless($product->in_shop, 404);
        }

        $this->product = $product;
        $this->choice = array_values((array) $product->defaultVariant()?->values);
        app(RecentlyViewed::class)->add($product);
    }

    /**
     * The choice matching the picked values (null for a product without choices).
     */
    public function selectedVariant(): ?ProductVariant
    {
        if (! $this->product->hasVariants()) {
            return null;
        }

        return $this->product->activeVariants()->first(fn (ProductVariant $variant) => array_values((array) $variant->values) === $this->choice);
    }

    /**
     * Pick a value of one option. When that combination does not exist, the closest one
     * with this value is picked (in stock first), so a valid choice is always selected.
     */
    public function choose(int $option, int $valueIndex): void
    {
        $value = $this->optionValues()[$option][$valueIndex] ?? null;

        if ($value === null) {
            return;
        }

        $this->choice[$option] = $value;

        if (! $this->selectedVariant()) {
            $candidates = $this->product->activeVariants()->filter(fn (ProductVariant $variant) => (($variant->values ?? [])[$option] ?? null) === $value);
            $pick = $candidates->first(fn (ProductVariant $variant) => $variant->inStock()) ?? $candidates->first();
            $this->choice = $pick ? array_values((array) $pick->values) : $this->choice;
        }

        $this->updatedQuantity();

        $photo = $this->selectedVariant()?->product_image_id;
        $index = $photo ? $this->product->images->search(fn ($image) => $image->id === $photo) : false;

        if ($index !== false) {
            $this->dispatch('variant-photo', index: $index);
        }
    }

    /**
     * Values of each option, in the order the choices were entered.
     *
     * @return list<list<string>>
     */
    private function optionValues(): array
    {
        $variants = $this->product->activeVariants();

        return collect($this->product->optionNames())
            ->keys()
            ->map(fn (int $i) => $variants->map(fn (ProductVariant $variant) => (string) (($variant->values ?? [])[$i] ?? ''))->filter(fn ($value) => $value !== '')->unique()->values()->all())
            ->all();
    }

    /**
     * Option buttons for the page: each value, whether it is picked, in stock with the
     * other picks, and its colour dot (when every choice with that value has the same one).
     *
     * @return list<array{name: string, values: list<array{value: string, selected: bool, available: bool, swatch: string|null}>}>
     */
    private function optionButtons(): array
    {
        $variants = $this->product->activeVariants();
        $buttons = [];

        foreach ($this->product->optionNames() as $i => $name) {
            $values = [];

            foreach ($this->optionValues()[$i] as $value) {
                $withValue = $variants->filter(fn (ProductVariant $variant) => (($variant->values ?? [])[$i] ?? null) === $value);
                $wanted = $this->choice;
                $wanted[$i] = $value;
                $match = $variants->first(fn (ProductVariant $variant) => array_values((array) $variant->values) === $wanted);
                $swatches = $withValue->pluck('swatch')->unique();

                $values[] = [
                    'value' => $value,
                    'selected' => ($this->choice[$i] ?? null) === $value,
                    'available' => $match ? $match->inStock() : $withValue->contains(fn (ProductVariant $variant) => $variant->inStock()),
                    'swatch' => $swatches->count() === 1 ? $swatches->first() : null,
                ];
            }

            $buttons[] = ['name' => $name, 'values' => $values];
        }

        return $buttons;
    }

    private function maxQuantity(): int
    {
        return $this->product->hasVariants() ? (int) $this->selectedVariant()?->maxQuantity() : $this->product->maxQuantity();
    }

    public function updatedQuantity(): void
    {
        $this->quantity = max(1, min(max(1, $this->maxQuantity()), (int) $this->quantity));
    }

    public function changeQuantity(int $by): void
    {
        $this->quantity += $by;
        $this->updatedQuantity();
    }

    public function add(): void
    {
        $this->addToCart($this->product->id, max(1, $this->quantity), $this->selectedVariant()?->id);
    }

    /**
     * "Buy now" for this product with the chosen quantity.
     */
    public function buyThis(): void
    {
        $this->buyNow($this->product->id, max(1, $this->quantity), $this->selectedVariant()?->id);
    }

    /** Mobile number typed for "tell me when it is back". */
    public string $alertPhone = '';

    public bool $alertSaved = false;

    /**
     * Put every product of a buy-together offer in the cart (one set).
     */
    public function addBundle(int $bundleId, Cart $cart): void
    {
        $bundle = Bundle::query()->with('products')->where('is_active', true)->findOrFail($bundleId);

        if (! $bundle->isAvailable()) {
            $this->dispatch('added-to-cart', message: __('Sorry, this offer is not available now.'));

            return;
        }

        foreach ($bundle->products as $product) {
            // A product with choices goes in with its first choice in stock.
            $variant = $product->load('variants')->hasVariants() ? $product->defaultVariant() : null;

            if ($cart->quantityOf($product, $variant) < 1) {
                $cart->add($product, 1, $variant);
            }
        }

        $this->dispatch('cart-updated');
        $this->dispatch('added-to-cart', message: __('Offer added: :name', ['name' => $bundle->label()]));
    }

    /**
     * "Tell me when it is back": save the number for this out-of-stock product.
     */
    public function requestStockAlert(OrderService $orders): void
    {
        $this->alertPhone = $orders->normalizePhone($this->alertPhone);
        $this->validate(['alertPhone' => ['required', 'regex:/^01[3-9]\d{8}$/']], [
            'alertPhone.regex' => __('Enter a valid mobile number, like 01712345678.'),
        ], ['alertPhone' => __('Mobile number')]);

        StockAlert::query()->updateOrCreate(
            ['product_id' => $this->product->id, 'phone' => $this->alertPhone],
            ['back_in_stock_at' => null, 'notified_at' => null],
        );

        $this->alertSaved = true;
    }

    public function render(): View
    {
        $this->product->load([
            'images',
            'variants',
            'specs' => fn ($query) => $query->where('source', ProductSpec::SOURCE_SPEC),
            'category.parent',
            'bundles' => fn ($query) => $query->where('is_active', true)->with('products.mainImage'),
            'reviews' => fn ($query) => $query->where('is_approved', true)->latest()->limit(20),
        ]);

        $related = Product::query()->onSite()->with('mainImage')
            ->when($this->product->site_category_id, fn ($query) => $query->where('site_category_id', $this->product->site_category_id))
            ->whereKeyNot($this->product->id)
            ->inRandomOrder()
            ->take(5)
            ->get();

        $images = $this->product->images->map->url();

        if ($images->isEmpty() && $this->product->shop_image_url) {
            $images = collect([$this->product->shop_image_url]);
        }

        $url = route('product', $this->product);
        $whatsapp = (string) settings()->get('whatsapp');

        $variant = $this->selectedVariant();
        $price = $variant ? $variant->price() : $this->product->price();

        return view('livewire.store.product-page', [
            'images' => $images->values(),
            'variant' => $variant,
            'options' => $this->optionButtons(),
            'price' => $price,
            'oldPrice' => $variant ? $variant->oldPrice() : $this->product->oldPrice(),
            'available' => $this->maxQuantity(),
            'related' => $related,
            'recent' => app(RecentlyViewed::class)->products(10, $this->product->id),
            'bundles' => $this->product->bundles->filter(fn (Bundle $bundle) => $bundle->isAvailable())->values(),
            'rating' => $this->product->ratingSummary(),
            'whatsappLink' => $whatsapp === '' ? null : 'https://wa.me/'.preg_replace('/\D+/', '', str_starts_with($whatsapp, '0') ? '88'.$whatsapp : $whatsapp)
                .'?text='.rawurlencode(__('I want to order: :name (:price)', ['name' => $variant ? $variant->fullName() : $this->product->displayName(), 'price' => money($price)])."\n".$url),
        ])->title($this->product->displayName())->layoutData([
            'description' => Str::limit(trim((string) $this->product->displayDescription()) ?: settings()->localized('tagline'), 180),
            'shareImage' => $images->first(),
            'shareType' => 'product',
            'sharePrice' => $this->product->price(),
            'pixelEvent' => ['ViewContent', [
                'content_ids' => [(string) $this->product->shop_product_id],
                'content_name' => $this->product->displayName(),
                'content_type' => 'product',
                'value' => $this->product->price(),
                'currency' => 'BDT',
            ]],
        ]);
    }
}
