@php($low = (int) settings()->get('low_stock_hint'))
<article class="p-card" wire:key="p-{{ $product->id }}">
    <a href="{{ route('product', $product) }}" class="p-thumb">
        @if ($product->imageUrl())
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->displayName() }}" loading="lazy">
        @else
            <x-icon name="image" class="placeholder" />
        @endif
        @if (! $product->inStock())
            <span class="badge badge-red p-flag">{{ __('Out of stock') }}</span>
        @elseif ($product->compare_price && (float) $product->compare_price > $product->price())
            <span class="badge badge-amber p-flag">-{{ bn_digits(round((1 - $product->price() / (float) $product->compare_price) * 100)) }}%</span>
        @endif
    </a>
    <div class="p-info">
        @if ($product->categoryLabel())
            <span class="p-cat">{{ $product->categoryLabel() }}</span>
        @endif
        <a href="{{ route('product', $product) }}" class="p-name">{{ $product->displayName() }}</a>
        <div>
            <span class="price">{{ money($product->price()) }}</span>
            @if ($product->compare_price && (float) $product->compare_price > $product->price())
                <span class="price-old">{{ money($product->compare_price) }}</span>
            @endif
        </div>
        @if ($product->inStock() && $low > 0 && $product->maxQuantity() <= $low)
            <span class="stock-low">{{ __('Only :qty left', ['qty' => bn_digits($product->maxQuantity())]) }}</span>
        @endif
        <div class="p-actions">
            @if ($product->inStock())
                <button type="button" class="btn btn-sm btn-block" wire:click="addToCart({{ $product->id }})" wire:loading.attr="disabled" wire:target="addToCart({{ $product->id }})">
                    <x-icon name="cart" class="icon-sm" /> {{ __('Add to cart') }}
                </button>
            @else
                <button type="button" class="btn btn-sm btn-block btn-light" disabled>{{ __('Out of stock') }}</button>
            @endif
        </div>
    </div>
</article>
