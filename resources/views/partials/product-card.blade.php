@php
    $saved = $product->savedAmount();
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
        <button type="button" class="p-quick" x-on:click.prevent.stop="$dispatch('quick-view', { id: {{ $product->id }} })" aria-label="{{ __('Quick view') }}" title="{{ __('Quick view') }}">
            <x-icon name="eye" class="icon-sm" /> <span>{{ __('Quick view') }}</span>
        </button>
    </a>
    <div class="p-info">
        <a href="{{ route('product', $product) }}" class="p-name">{{ $product->displayName() }}</a>
        <div class="p-bottom">
            <div class="p-prices">
                @if ($saved > 0)<span class="old">{{ money($product->compare_price) }}</span>@endif
                <span class="now">{{ money($product->price()) }}</span>
            </div>
            @if ($product->inStock())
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
