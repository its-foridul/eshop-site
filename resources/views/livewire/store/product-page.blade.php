@php
    $p = $product;
    $low = (int) settings()->get('low_stock_hint');
    $hasDiscount = $p->compare_price && (float) $p->compare_price > $p->price();
@endphp
<div class="container">
    <nav class="breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a> <span>/</span>
        @if ($p->category_id)
            <a href="{{ route('shop', ['category' => $p->category_id]) }}">{{ $p->categoryLabel() }}</a> <span>/</span>
        @endif
        <span>{{ $p->displayName() }}</span>
    </nav>

    <div class="product-layout">
        <div x-data="{ active: 0 }">
            <div class="gallery-main">
                @forelse ($images as $i => $url)
                    <img x-show="active === {{ $i }}" @if ($i > 0) x-cloak @endif src="{{ $url }}" alt="{{ $p->displayName() }}">
                @empty
                    <x-icon name="image" style="width:80px;height:80px;color:#9ca3af" />
                @endforelse
            </div>
            @if ($images->count() > 1)
                <div class="gallery-thumbs">
                    @foreach ($images as $i => $url)
                        <button type="button" x-on:click="active = {{ $i }}" :class="{ 'is-on': active === {{ $i }} }" aria-label="{{ __('Photo :n', ['n' => $i + 1]) }}">
                            <img src="{{ $url }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            @if ($p->brand)<p class="muted small">{{ $p->brand }}</p>@endif
            <h1 class="product-title">{{ $p->displayName() }}</h1>

            <div class="row mt-3" style="align-items:baseline">
                <span class="product-price">{{ money($p->price()) }}</span>
                @if ($hasDiscount)
                    <span class="price-old" style="font-size:16px">{{ money($p->compare_price) }}</span>
                    <span class="badge badge-amber">-{{ bn_digits(round((1 - $p->price() / (float) $p->compare_price) * 100)) }}%</span>
                @endif
            </div>

            <div class="mt-2">
                @if (! $p->inStock())
                    <span class="stock-out">{{ __('Out of stock') }}</span>
                @elseif ($low > 0 && $p->maxQuantity() <= $low)
                    <span class="stock-low">{{ __('Only :qty left', ['qty' => bn_digits($p->maxQuantity())]) }}</span>
                @else
                    <span class="stock-ok">✓ {{ __('In stock') }}</span>
                @endif
            </div>

            @if ($p->inStock())
                <div class="row wrap mt-4" style="gap:10px">
                    <div class="qty" x-data>
                        <button type="button" wire:click="$set('quantity', {{ max(1, $quantity - 1) }})" aria-label="{{ __('Less') }}">−</button>
                        <input type="number" wire:model.blur="quantity" min="1" max="{{ $p->maxQuantity() }}" aria-label="{{ __('Quantity') }}">
                        <button type="button" wire:click="$set('quantity', {{ min($p->maxQuantity(), $quantity + 1) }})" aria-label="{{ __('More') }}">+</button>
                    </div>
                    <button type="button" class="btn btn-lg grow" wire:click="add" wire:loading.attr="disabled"><x-icon name="cart" /> {{ __('Add to cart') }}</button>
                </div>
                <button type="button" class="btn btn-accent btn-lg btn-block mt-3" wire:click="buyNow" wire:loading.attr="disabled">{{ __('Buy now') }}</button>
            @endif

            <div class="card mt-6">
                <div class="card-body">
                    <dl class="spec" style="margin:0">
                        @if ($p->categoryLabel())<dt>{{ __('Category') }}</dt><dd>{{ $p->categoryLabel() }}</dd>@endif
                        @if ($p->brand)<dt>{{ __('Brand') }}</dt><dd>{{ $p->brand }}</dd>@endif
                        @if ($p->compatible_models)<dt>{{ __('Fits models') }}</dt><dd>{{ $p->compatible_models }}</dd>@endif
                        @if ($p->warranty_days)<dt>{{ __('Warranty') }}</dt><dd>{{ __(':days days', ['days' => bn_digits($p->warranty_days)]) }}</dd>@endif
                        @if ($p->sku)<dt>{{ __('Code') }}</dt><dd>{{ $p->sku }}</dd>@endif
                    </dl>
                </div>
            </div>

            <div class="row wrap mt-4 small muted" style="gap:16px">
                @if (settings()->bool('delivery_enabled'))<span class="row"><x-icon name="truck" class="icon-sm" /> {{ __('Home delivery') }}</span>@endif
                @if (settings()->bool('cod_enabled'))<span class="row"><x-icon name="cash" class="icon-sm" /> {{ __('Cash on delivery') }}</span>@endif
                @if (settings()->bool('pickup_enabled'))<span class="row"><x-icon name="store" class="icon-sm" /> {{ __('Shop pickup') }}</span>@endif
            </div>
        </div>
    </div>

    @if ($p->displayDescription())
        <section class="card mt-6">
            <div class="card-head"><h2 class="card-title">{{ __('Details') }}</h2></div>
            <div class="card-body prose">{{ $p->displayDescription() }}</div>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="mt-8">
            <h2 class="section-title mb-3">{{ __('You may also like') }}</h2>
            <div class="grid-products">
                @foreach ($related as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif
</div>
