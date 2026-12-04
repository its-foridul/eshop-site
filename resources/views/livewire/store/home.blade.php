@php
    use App\Enums\HomeSectionType;
@endphp
<div class="container">
    {{-- Slider + side banners --}}
    <div class="top-banners {{ $sideBanners->isNotEmpty() ? 'has-side' : '' }}">
        @if ($slides->isNotEmpty())
            <div class="slider" x-data="{ i: 0, n: {{ $slides->count() }}, timer: null, go(k) { this.i = (k + this.n) % this.n }, start() { if (this.n > 1) this.timer = setInterval(() => this.go(this.i + 1), 5000) } }" x-init="start()" x-on:mouseenter="clearInterval(timer)" x-on:mouseleave="start()">
                @foreach ($slides as $k => $slide)
                    <a href="{{ $slide->link ?: '#' }}" class="slide" :style="i === {{ $k }} ? 'opacity:1; z-index:1' : 'opacity:0; z-index:0'" @if ($k > 0) style="opacity:0" @endif @unless ($slide->link) onclick="return false" @endunless>
                        <img src="{{ $slide->imageUrl() }}" alt="{{ $slide->title }}" @if ($k > 0) loading="lazy" @endif>
                    </a>
                @endforeach
                @if ($slides->count() > 1)
                    <button type="button" class="slider-arrow prev" x-on:click="go(i - 1)" aria-label="{{ __('Previous') }}" style="z-index:2"><x-icon name="chevron-left" class="icon-sm" /></button>
                    <button type="button" class="slider-arrow next" x-on:click="go(i + 1)" aria-label="{{ __('Next') }}" style="z-index:2"><x-icon name="chevron-right" class="icon-sm" /></button>
                    <div class="slider-dots" style="z-index:2">
                        @foreach ($slides as $k => $slide)
                            <button type="button" :class="{ 'is-on': i === {{ $k }} }" x-on:click="go({{ $k }})" aria-label="{{ __('Photo :n', ['n' => $k + 1]) }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <section class="hero-fallback">
                <h1>{{ settings()->localized('site_name') }}</h1>
                <p>{{ settings()->localized('tagline') }}</p>
                <div><a href="{{ route('shop') }}" class="btn btn-accent">{{ __('Shop now') }} <x-icon name="arrow-right" class="icon-sm" /></a></div>
            </section>
        @endif

        @if ($sideBanners->isNotEmpty())
            <div class="side-banners {{ $sideBanners->count() === 1 ? 'one' : '' }}">
                @foreach ($sideBanners as $banner)
                    <a href="{{ $banner->link ?: '#' }}" @unless ($banner->link) onclick="return false" @endunless>
                        <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}">
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if ($notice)
        <div class="notice" role="marquee"><span>{{ $notice }}</span></div>
    @endif

    {{-- Find accessories by phone model --}}
    <form action="{{ route('shop') }}" method="get" class="model-finder">
        <div class="model-finder-text">
            <span class="model-finder-icon"><x-icon name="phone" /></span>
            <span>
                <b>{{ __('Find accessories for your phone') }}</b>
                <span class="muted small">{{ __('Type your phone model: cover, glass, charger and more that fit it') }}</span>
            </span>
        </div>
        <div class="model-finder-input">
            <input type="search" name="model" list="home-models" required placeholder="{{ __('e.g. Redmi Note 13, iPhone 15, Galaxy A15') }}" aria-label="{{ __('Your phone model') }}">
            <button type="submit"><x-icon name="search" class="icon-sm" /> {{ __('Find') }}</button>
        </div>
        <datalist id="home-models">
            @foreach ($knownModels as $known)
                <option value="{{ $known }}">
            @endforeach
        </datalist>
    </form>

    @foreach ($blocks as $block)
        @php
            $section = $block['section'];
            $items = $block['items'];
        @endphp
        <section class="s-section" wire:key="block-{{ $section->id }}">
            @switch ($section->type)
                @case (HomeSectionType::PromoBanners)
                    <div class="promos {{ $items->count() === 2 ? 'two' : '' }}">
                        @foreach ($items as $banner)
                            @if ($banner->link)
                                <a href="{{ $banner->link }}"><img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" loading="lazy"></a>
                            @else
                                <div class="promo"><img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" loading="lazy"></div>
                            @endif
                        @endforeach
                    </div>
                    @break

                @case (HomeSectionType::FeaturedCategories)
                    <div class="s-title">
                        <h2>{{ $section->heading() }}</h2>
                        <p>{{ __('Find the product you are looking for') }}</p>
                    </div>
                    <div class="cat-board">
                        @foreach ($items as $category)
                            <a href="{{ route('category', $category) }}">
                                <span class="tile-img">
                                    @if ($category->imageUrl())
                                        <img src="{{ $category->imageUrl() }}" alt="" loading="lazy">
                                    @else
                                        <x-icon name="box" />
                                    @endif
                                </span>
                                <span>{{ $category->label() }}</span>
                            </a>
                        @endforeach
                    </div>
                    @break

                @case (HomeSectionType::FlashSale)
                    @php
                        $firstEnd = $items->pluck('sale_ends_at')->filter()->sort()->first();
                    @endphp
                    <div class="flash-head">
                        <h2>⚡ {{ $section->heading() }}</h2>
                        @if ($firstEnd)
                            <div class="flash-timer" x-data="countdown(@js($firstEnd->toIso8601String()))" x-show="! over">
                                <span class="muted small">{{ __('Ends in') }}</span>
                                <span class="flash-clock"><template x-if="days > 0"><b x-text="days + 'd'"></b></template> <b x-text="left"></b></span>
                            </div>
                        @endif
                        <a href="{{ route('shop', ['sale' => 1]) }}" class="see-all">{{ __('See all') }} →</a>
                    </div>
                    <div class="grid-products cols-5 flash-grid">
                        @foreach ($items as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                    @break

                @case (HomeSectionType::Testimonials)
                    <div class="s-title">
                        <h2>{{ $section->heading() }}</h2>
                        <p>{{ __('Real words from our customers') }}</p>
                    </div>
                    <div class="testimonials">
                        @foreach ($items as $quote)
                            <figure class="testimonial">
                                @include('partials.stars', ['value' => $quote->rating])
                                <blockquote>“{{ $quote->text }}”</blockquote>
                                <figcaption>
                                    @if ($quote->photoUrl())
                                        <img src="{{ $quote->photoUrl() }}" alt="" loading="lazy">
                                    @else
                                        <span class="t-avatar">{{ mb_strtoupper(mb_substr($quote->name, 0, 1)) }}</span>
                                    @endif
                                    <span><b>{{ $quote->name }}</b>@if ($quote->place)<span class="muted small" style="display:block">{{ $quote->place }}</span>@endif</span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                    @break

                @case (HomeSectionType::Brands)
                    <div class="s-title">
                        <h2>{{ $section->heading() }}</h2>
                        <p>{{ __('Genuine products from trusted brands') }}</p>
                    </div>
                    <div class="brand-row">
                        @foreach ($items as $brand)
                            <a href="{{ route('shop', ['brand' => $brand->slug]) }}" class="brand-tile" title="{{ $brand->name }}">
                                @if ($brand->logoUrl())
                                    <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }}" loading="lazy">
                                @else
                                    <span>{{ $brand->name }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    @break

                @default
                    <div class="s-title">
                        <h2>{{ $section->heading() }}</h2>
                        <p>{{ $section->type === HomeSectionType::NewArrivals ? __('Just arrived in our shop') : __('Find the product you are looking for') }}</p>
                        @if ($section->type === HomeSectionType::CategoryProducts)
                            <a href="{{ route('category', $section->category) }}" class="see-all">{{ __('See all') }} →</a>
                        @elseif ($section->type === HomeSectionType::NewArrivals)
                            <a href="{{ route('shop') }}" class="see-all">{{ __('See all') }} →</a>
                        @endif
                    </div>
                    <div class="grid-products cols-5">
                        @foreach ($items as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
            @endswitch
        </section>
    @endforeach

    @if ($blocks->isEmpty())
        <div class="card empty mt-8">
            <x-icon name="box" />
            <p class="bold">{{ __('Products are coming soon.') }}</p>
        </div>
    @endif
</div>
