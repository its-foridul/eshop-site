@php
    $saved = $product->savedAmount();
    $saleEnds = $product->isOnSale() ? $product->sale_ends_at : null;
    $rating = array_key_exists('reviews_avg_rating', $product->getAttributes()) ? $product->ratingSummary() : null;
@endphp
<article class="p-card" wire:key="p-{{ $product->id }}">
    <a href="{{ route('product', $product) }}" class="p-thumb">
        @if ($product->imageUrl())
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->displayName() }}" loading="lazy">
        @else
            <x-icon name="image" class="placeholder" />
        @endif
        @if ($saved > 0)
            <span class="p-save-badge">{{ __('Save: :amount', ['amount' => money($saved)]) }}</span>
        @endif
        @unless ($product->inStock())
            <span class="badge badge-red p-out-badge">{{ __('Out of stock') }}</span>
        @endunless
        @if ($saleEnds)
            <span class="p-sale-timer" x-data="countdown(@js($saleEnds->toIso8601String()))" x-show="! over">⚡ <span x-text="days > 0 ? days + 'd ' + left : left"></span></span>
        @endif
        <button type="button" class="p-quick" x-on:click.prevent.stop="$dispatch('quick-view', { id: {{ $product->id }} })" aria-label="{{ __('Quick view') }}" title="{{ __('Quick view') }}">
            <x-icon name="eye" class="icon-sm" /> <span>{{ __('Quick view') }}</span>
        </button>
    </a>
    <div class="p-info">
        <a href="{{ route('product', $product) }}" class="p-name">{{ $product->displayName() }}</a>
        @if ($rating && $rating['count'] > 0)
            <span class="p-stars" title="{{ __(':avg out of 5', ['avg' => bn_digits($rating['average'])]) }}">@include('partials.stars', ['value' => $rating['average']]) <span class="muted">({{ bn_digits($rating['count']) }})</span></span>
        @endif
        <div class="p-bottom">
            <div class="p-prices">
                @if ($saved > 0)<span class="old">{{ money($product->oldPrice()) }}</span>@endif
                <span class="now">{{ money($product->price()) }}</span>
            </div>
            @if ($product->inStock() && $product->hasVariants())
                <div class="p-btns">
                    <a href="{{ route('product', $product) }}" class="p-buy" style="text-align:center">{{ __('Choose options') }}</a>
                </div>
            @elseif ($product->inStock())
                <div class="p-btns">
                    <button type="button" class="p-cart" wire:click="addToCart({{ $product->id }})" wire:loading.attr="disabled" wire:target="addToCart({{ $product->id }})" title="{{ __('Add to cart') }}" aria-label="{{ __('Add to cart') }}">
                        <x-icon name="cart" class="icon-sm" />
                    </button>
                    <button type="button" class="p-buy" wire:click="buyNow({{ $product->id }})" wire:loading.attr="disabled" wire:target="buyNow({{ $product->id }})">{{ __('Buy now') }}</button>
                </div>
            @else
                <span class="p-out">{{ __('Out of stock') }}</span>
            @endif
        </div>
    </div>
</article>
