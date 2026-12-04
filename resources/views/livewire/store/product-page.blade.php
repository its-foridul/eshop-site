@php
    $p = $product;
    $low = (int) settings()->get('low_stock_hint');
    $saved = $p->savedAmount();
    $phone = settings()->get('phone');
    $specs = array_filter([
        __('Category') => $p->categoryLabel(),
        __('Brand') => $p->brand,
        __('Fits models') => implode(', ', $p->fitsModels()) ?: null,
        __('Warranty') => $p->warranty_days ? __(':days days', ['days' => bn_digits($p->warranty_days)]) : null,
        __('Product code') => $p->sku,
        __('Unit') => $p->unit,
    ]);
@endphp
<div class="container">
    <nav class="breadcrumb" aria-label="{{ __('Breadcrumb') }}">
        <a href="{{ route('home') }}">{{ __('Home') }}</a> <span>/</span>
        @if ($p->category?->parent)
            <a href="{{ route('category', $p->category->parent) }}">{{ $p->category->parent->label() }}</a> <span>/</span>
        @endif
        @if ($p->category)
            <a href="{{ route('category', $p->category) }}">{{ $p->category->label() }}</a> <span>/</span>
        @endif
        <span>{{ $p->displayName() }}</span>
    </nav>

    <div class="product-box mt-3">
        <div class="product-layout" style="margin-top:0">
            {{-- Gallery. Click the photo to open it big; zoom and drag inside (public/js/gallery.js). --}}
            <div x-data="gallery({{ $images->count() }})"
                x-on:keydown.escape.window="open && close()"
                x-on:keydown.arrow-right.window="open && go(active + 1)"
                x-on:keydown.arrow-left.window="open && go(active - 1)">
                <div class="gallery-main" @if ($images->isNotEmpty()) role="button" tabindex="0" x-on:click="show()" x-on:keydown.enter="show()" style="cursor:zoom-in; position:relative" title="{{ __('Click to see bigger') }}" @endif>
                    @forelse ($images as $i => $url)
                        <img x-show="active === {{ $i }}" @if ($i > 0) x-cloak @endif src="{{ $url }}" alt="{{ $p->displayName() }}">
                    @empty
                        <x-icon name="image" style="width:80px;height:80px;color:#9ca3af" />
                    @endforelse
                    @if ($images->isNotEmpty())
                        <span class="zoom-hint"><x-icon name="search" class="icon-sm" /> {{ __('Click to see bigger') }}</span>
                    @endif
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

                @if ($images->isNotEmpty())
                    <div class="lightbox" x-show="open" x-cloak x-transition.opacity x-trap.noscroll="open" role="dialog" aria-modal="true" aria-label="{{ $p->displayName() }}">
                        <div class="lb-top">
                            <span class="lb-count" x-text="(active + 1) + ' / ' + count"></span>
                            <span class="lb-help" x-text="zoomed ? @js(__('Drag to move · click to zoom out')) : @js(__('Click on the photo to zoom'))"></span>
                            <button type="button" class="lb-btn" x-on:click="toggleZoom($refs['photo' + active])" :aria-pressed="zoomed" aria-label="{{ __('Zoom') }}"><x-icon name="search" /></button>
                            <button type="button" class="lb-btn" x-on:click="close()" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
                        </div>
                        <div class="lb-stage" :class="{ 'is-zoomed': zoomed }" x-on:click.self="zoomed || close()">
                            @foreach ($images as $i => $url)
                                <img x-show="active === {{ $i }}" x-ref="photo{{ $i }}" src="{{ $url }}" alt="{{ $p->displayName() }}" loading="lazy" draggable="false"
                                     :style="active === {{ $i }} ? style() : ''"
                                     x-on:pointerdown.prevent="down($event)"
                                     x-on:pointermove="move($event)"
                                     x-on:pointerup="up($event)"
                                     x-on:pointercancel="dragging = false"
                                     x-on:wheel.prevent="wheel($event)">
                            @endforeach
                        </div>
                        @if ($images->count() > 1)
                            <button type="button" class="lb-arrow prev" x-on:click="go(active - 1)" aria-label="{{ __('Previous') }}"><x-icon name="chevron-left" /></button>
                            <button type="button" class="lb-arrow next" x-on:click="go(active + 1)" aria-label="{{ __('Next') }}"><x-icon name="chevron-right" /></button>
                            <div class="lb-thumbs">
                                @foreach ($images as $i => $url)
                                    <button type="button" x-on:click="go({{ $i }})" :class="{ 'is-on': active === {{ $i }} }" aria-label="{{ __('Photo :n', ['n' => $i + 1]) }}">
                                        <img src="{{ $url }}" alt="" loading="lazy">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div>
                <h1 class="product-title">{{ $p->displayName() }}</h1>

                <div class="key-info">
                    <span>{{ __('Status') }}:
                        @if ($p->inStock())
                            <b class="stock-ok">{{ __('In stock') }}</b>
                        @else
                            <b class="stock-out">{{ __('Out of stock') }}</b>
                        @endif
                    </span>
                    @if ($p->sku)<span>{{ __('Product code') }}: <b>{{ $p->sku }}</b></span>@endif
                    @if ($p->brand)<span>{{ __('Brand') }}: <b>{{ $p->brand }}</b></span>@endif
                    @if ($p->warranty_days)<span>{{ __('Warranty') }}: <b>{{ __(':days days', ['days' => bn_digits($p->warranty_days)]) }}</b></span>@endif
                </div>

                <div class="price-box">
                    <div class="row wrap" style="align-items:baseline">
                        <span class="product-price" style="color:var(--price)">{{ money($p->price()) }}</span>
                        @if ($saved > 0)
                            <span class="price-old" style="font-size:17px">{{ money($p->compare_price) }}</span>
                            <span class="p-save">{{ __('Save :amount', ['amount' => money($saved)]) }}</span>
                        @endif
                    </div>
                    @if ($p->inStock() && $low > 0 && $p->maxQuantity() <= $low)
                        <p class="stock-low mt-1">{{ __('Only :qty left', ['qty' => bn_digits($p->maxQuantity())]) }}</p>
                    @endif
                </div>

                @if ($p->fitsModels())
                    <div class="fits mt-3">
                        <span class="small bold">📱 {{ __('Fits models') }}:</span>
                        @foreach ($p->fitsModels() as $fit)
                            <a href="{{ route('shop', ['model' => $fit]) }}" class="fit-chip" title="{{ __('More for :model', ['model' => $fit]) }}">{{ $fit }}</a>
                        @endforeach
                    </div>
                @endif

                @if ($p->inStock())
                    <div class="product-actions">
                        <div class="qty">
                            <button type="button" wire:click="changeQuantity(-1)" @disabled($quantity <= 1) aria-label="{{ __('Less') }}">−</button>
                            <input type="number" wire:model.blur="quantity" min="1" max="{{ $p->maxQuantity() }}" aria-label="{{ __('Quantity') }}">
                            <button type="button" wire:click="changeQuantity(1)" @disabled($quantity >= $p->maxQuantity()) aria-label="{{ __('More') }}">+</button>
                        </div>
                        <button type="button" class="btn btn-accent" wire:click="buyThis" wire:loading.attr="disabled">{{ __('Buy now') }}</button>
                        <button type="button" class="btn btn-light" style="border-color:var(--accent); color:var(--accent)" wire:click="add" wire:loading.attr="disabled"><x-icon name="cart" class="icon-sm" /> {{ __('Add to cart') }}</button>
                    </div>
                @endif

                @if ($whatsappLink)
                    <a href="{{ $whatsappLink }}" target="_blank" rel="noopener" class="btn btn-block wa-order mt-3">
                        <x-icon name="whatsapp" class="icon-sm" /> {{ __('Order on WhatsApp') }}
                    </a>
                @endif

                @if ($phone)
                    <div class="contact-box">
                        <span class="icon-wrap" style="width:42px;height:42px;border-radius:50%;background:var(--brand-soft);color:var(--brand);display:grid;place-items:center"><x-icon name="phone" class="icon-sm" /></span>
                        <span>
                            <span class="muted small">{{ __('Need help? Call us') }}</span><br>
                            <a href="tel:{{ $phone }}" class="bold" style="font-size:17px">{{ bn_digits($phone) }}</a>
                        </span>
                    </div>
                @endif

                <div class="row wrap mt-4 small muted" style="gap:16px">
                    @if (settings()->bool('delivery_enabled'))<span class="row"><x-icon name="truck" class="icon-sm" /> {{ __('Home delivery') }}</span>@endif
                    @if (settings()->bool('cod_enabled'))<span class="row"><x-icon name="cash" class="icon-sm" /> {{ __('Cash on delivery') }}</span>@endif
                    @if (settings()->bool('pickup_enabled'))<span class="row"><x-icon name="store" class="icon-sm" /> {{ __('Shop pickup') }}</span>@endif
                </div>
            </div>
        </div>
    </div>

    {{-- Specification / Description tabs --}}
    <section class="product-box mt-4" x-data="{ tab: '{{ $p->displayDescription() ? 'desc' : 'spec' }}' }">
        <div class="ptabs" role="tablist">
            @if ($p->displayDescription())
                <button type="button" role="tab" :class="{ 'is-on': tab === 'desc' }" x-on:click="tab = 'desc'">{{ __('Description') }}</button>
            @endif
            <button type="button" role="tab" :class="{ 'is-on': tab === 'spec' }" x-on:click="tab = 'spec'">{{ __('Specification') }}</button>
        </div>
        @if ($p->displayDescription())
            <div x-show="tab === 'desc'" class="prose mt-4">{{ $p->displayDescription() }}</div>
        @endif
        <div x-show="tab === 'spec'" @if ($p->displayDescription()) x-cloak @endif class="mt-4">
            <table class="spec-table">
                @foreach ($specs as $label => $value)
                    <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
                @endforeach
            </table>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="s-section">
            <div class="s-title"><h2>{{ __('Related products') }}</h2></div>
            <div class="grid-products cols-5">
                @foreach ($related as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif

    @if ($recent->isNotEmpty())
        <section class="s-section">
            <div class="s-title"><h2>{{ __('Recently viewed') }}</h2></div>
            <div class="grid-products cols-5">
                @foreach ($recent as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif
</div>
