<?php

namespace App\Livewire\Store;

use App\Models\Bundle;
use App\Models\Product;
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
        app(RecentlyViewed::class)->add($product);
    }

    public function updatedQuantity(): void
    {
        $this->quantity = max(1, min(max(1, $this->product->maxQuantity()), (int) $this->quantity));
    }

    public function changeQuantity(int $by): void
    {
        $this->quantity += $by;
        $this->updatedQuantity();
    }

    public function add(): void
    {
        $this->addToCart($this->product->id, max(1, $this->quantity));
    }

    /**
     * "Buy now" for this product with the chosen quantity.
     */
    public function buyThis(): void
    {
        $this->buyNow($this->product->id, max(1, $this->quantity));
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
            if (($cart->raw()[$product->id] ?? 0) < 1) {
                $cart->add($product, 1);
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

        return view('livewire.store.product-page', [
            'images' => $images->values(),
            'related' => $related,
            'recent' => app(RecentlyViewed::class)->products(10, $this->product->id),
            'bundles' => $this->product->bundles->filter(fn (Bundle $bundle) => $bundle->isAvailable())->values(),
            'rating' => $this->product->ratingSummary(),
            'whatsappLink' => $whatsapp === '' ? null : 'https://wa.me/'.preg_replace('/\D+/', '', str_starts_with($whatsapp, '0') ? '88'.$whatsapp : $whatsapp)
                .'?text='.rawurlencode(__('I want to order: :name (:price)', ['name' => $this->product->displayName(), 'price' => money($this->product->price())])."\n".$url),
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
