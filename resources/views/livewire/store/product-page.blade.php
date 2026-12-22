@php
    $p = $product;
    $low = (int) settings()->get('low_stock_hint');
    $saved = $oldPrice ? round($oldPrice - $price, 2) : 0;
    $inStock = $available >= 1;
    $phone = settings()->get('phone');
    $specs = array_filter([
        __('Category') => $p->categoryLabel(),
        __('Brand') => $p->brand,
        __('Fits models') => implode(', ', $p->fitsModels()) ?: null,
        __('Warranty') => $p->warranty_days ? __(':days days', ['days' => bn_digits($p->warranty_days)]) : null,
        __('Product code') => $p->sku,
        __('Unit') => $p->unit,
    ]);
    // The admin's own details (RAM, display, …) come first.
    $specs = $p->specs->mapWithKeys(fn ($spec) => [$spec->name => $spec->value])->all() + $specs;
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
                x-on:variant-photo.window="active = $event.detail.index"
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
                @if ($rating['count'] > 0)
                    <a href="#reviews" class="row mt-1 small" style="gap:6px">@include('partials.stars', ['value' => $rating['average']]) <b>{{ bn_digits($rating['average']) }}</b> <span class="muted">({{ __(':count reviews', ['count' => bn_digits($rating['count'])]) }})</span></a>
                @endif

                <div class="key-info">
                    <span>{{ __('Status') }}:
                        @if ($inStock)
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
                    @if ($p->isOnSale() && $p->sale_ends_at)
                        <div class="sale-strip" x-data="countdown(@js($p->sale_ends_at->toIso8601String()))" x-show="! over">
                            ⚡ {{ __('Flash sale ends in') }} <b><template x-if="days > 0"><span x-text="days + 'd '"></span></template><span x-text="left"></span></b>
                        </div>
                    @endif
                    <div class="row wrap" style="align-items:baseline">
                        <span class="product-price" style="color:var(--price)">{{ money($price) }}</span>
                        @if ($saved > 0)
                            <span class="price-old" style="font-size:17px">{{ money($oldPrice) }}</span>
                            <span class="p-save">{{ __('Save :amount', ['amount' => money($saved)]) }}</span>
                        @endif
                    </div>
                    @if ($inStock && $low > 0 && $available <= $low)
                        <p class="stock-low mt-1">{{ __('Only :qty left', ['qty' => bn_digits($available)]) }}</p>
                    @endif
                </div>

                {{-- Choices: colour, RAM/storage… --}}
                @if ($options)
                    <div class="variant-picker">
                        @foreach ($options as $i => $option)
                            <div class="vp-group" wire:key="opt-{{ $i }}">
                                <p class="vp-name">{{ $option['name'] }}: <b>{{ $choice[$i] ?? '' }}</b></p>
                                <div class="vp-values">
                                    @foreach ($option['values'] as $j => $value)
                                        <button type="button" wire:click="choose({{ $i }}, {{ $j }})" wire:loading.attr="disabled" wire:target="choose"
                                            class="vp-btn {{ $value['selected'] ? 'is-on' : '' }} {{ $value['available'] ? '' : 'is-out' }}"
                                            aria-pressed="{{ $value['selected'] ? 'true' : 'false' }}" title="{{ $value['available'] ? $value['value'] : $value['value'].' · '.__('Out of stock') }}">
                                            @if ($value['swatch'])<span class="vp-swatch" style="background: {{ $value['swatch'] }}"></span>@endif
                                            {{ $value['value'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($p->fitsModels())
                    <div class="fits mt-3">
                        <span class="small bold">📱 {{ __('Fits models') }}:</span>
                        @foreach ($p->fitsModels() as $fit)
                            <a href="{{ route('shop', ['model' => $fit]) }}" class="fit-chip" title="{{ __('More for :model', ['model' => $fit]) }}">{{ $fit }}</a>
                        @endforeach
                    </div>
                @endif

                @if ($inStock)
                    <div class="product-actions">
                        <div class="qty">
                            <button type="button" wire:click="changeQuantity(-1)" @disabled($quantity <= 1) aria-label="{{ __('Less') }}">−</button>
                            <input type="number" wire:model.blur="quantity" min="1" max="{{ $available }}" aria-label="{{ __('Quantity') }}">
                            <button type="button" wire:click="changeQuantity(1)" @disabled($quantity >= $available) aria-label="{{ __('More') }}">+</button>
                        </div>
                        <button type="button" class="btn btn-accent" wire:click="buyThis" wire:loading.attr="disabled">{{ __('Buy now') }}</button>
                        <button type="button" class="btn btn-light" style="border-color:var(--accent); color:var(--accent)" wire:click="add" wire:loading.attr="disabled"><x-icon name="cart" class="icon-sm" /> {{ __('Add to cart') }}</button>
                    </div>
                @else
                    {{-- Out of stock: leave a number, we tell them when it is back --}}
                    <div class="stock-alert mt-3">
                        @if ($alertSaved)
                            <p class="stock-ok">✓ {{ __('Done! We will tell you on :phone when it is back.', ['phone' => bn_digits($alertPhone)]) }}</p>
                        @else
                            <p class="bold">🔔 {{ __('Tell me when it is back in stock') }}</p>
                            <form wire:submit="requestStockAlert" class="row mt-2">
                                <input type="tel" wire:model="alertPhone" class="input @error('alertPhone') is-invalid @enderror" placeholder="01XXXXXXXXX" inputmode="tel" style="min-height:42px">
                                <button type="submit" class="btn" wire:loading.attr="disabled">{{ __('Notify me') }}</button>
                            </form>
                            @error('alertPhone')<p class="error">{{ $message }}</p>@enderror
                        @endif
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

    {{-- Buy together offers --}}
    @foreach ($bundles as $bundle)
        @php
            $setPrice = $bundle->setPrice();
        @endphp
        <section class="product-box mt-4 bundle-box" wire:key="bundle-{{ $bundle->id }}">
            <div class="row-between wrap">
                <h2 class="card-title">🎁 {{ __('Buy together and save') }}: {{ $bundle->label() }}</h2>
                <span class="p-save">{{ __('Save :amount', ['amount' => money($bundle->discount)]) }}</span>
            </div>
            <div class="bundle-items mt-3">
                @foreach ($bundle->products as $item)
                    <a href="{{ route('product', $item) }}" class="bundle-item {{ $item->id === $p->id ? 'is-this' : '' }}">
                        <span class="cart-thumb">@if ($item->imageUrl())<img src="{{ $item->imageUrl() }}" alt="">@else<x-icon name="image" style="color:#9ca3af" />@endif</span>
                        <span class="small">{{ $item->displayName() }}<br><b>{{ money($item->price()) }}</b></span>
                    </a>
                    @unless ($loop->last)<span class="bundle-plus">+</span>@endunless
                @endforeach
            </div>
            <div class="row-between wrap mt-3">
                <span>{{ __('Together') }}: <span class="price-old">{{ money($setPrice['normal']) }}</span> <b style="color:var(--price); font-size:20px">{{ money($setPrice['offer']) }}</b></span>
                <button type="button" class="btn btn-accent" wire:click="addBundle({{ $bundle->id }})" wire:loading.attr="disabled"><x-icon name="cart" class="icon-sm" /> {{ __('Add all to cart') }}</button>
            </div>
        </section>
    @endforeach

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

    {{-- Reviews --}}
    <section class="product-box mt-4" id="reviews">
        <div class="row-between wrap">
            <h2 class="card-title">⭐ {{ __('Customer reviews') }}</h2>
            @if ($rating['count'] > 0)
                <span class="row" style="gap:6px">@include('partials.stars', ['value' => $rating['average']]) <b>{{ bn_digits($rating['average']) }}/৫</b> <span class="muted small">({{ bn_digits($rating['count']) }})</span></span>
            @endif
        </div>
        @forelse ($p->reviews as $review)
            <div class="review" wire:key="review-{{ $review->id }}">
                <div class="row-between">
                    <span class="row" style="gap:8px"><span class="t-avatar" style="width:32px;height:32px">{{ mb_strtoupper(mb_substr($review->name, 0, 1)) }}</span> <b>{{ $review->shortName() }}</b> <span class="badge badge-green">✓ {{ __('Bought it') }}</span></span>
                    <span class="muted small">{{ bn_digits($review->created_at->format('d M Y')) }}</span>
                </div>
                <div class="mt-1">@include('partials.stars', ['value' => $review->rating])</div>
                @if ($review->comment)<p class="mt-1">{{ $review->comment }}</p>@endif
                @if ($review->photoUrl())<a href="{{ $review->photoUrl() }}" target="_blank"><img src="{{ $review->photoUrl() }}" alt="" class="review-photo" loading="lazy"></a>@endif
            </div>
        @empty
            <p class="muted mt-3">{{ __('No reviews yet. Customers can review after they receive the product (from “Track order”).') }}</p>
        @endforelse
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
