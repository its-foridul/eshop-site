@php($banner = settings()->get('banner'))
<div class="container">
    <section class="hero {{ $banner ? 'has-image' : '' }}" @if ($banner) style="background-image:url('{{ asset('storage/'.$banner) }}')" @endif>
        @unless ($banner)<span class="hero-blob"></span>@endunless
        <div>
            <h1>{{ settings()->localized('site_name') }}</h1>
            <p>{{ settings()->localized('tagline') }}</p>
            <a href="{{ route('shop') }}" class="btn btn-accent btn-lg">{{ __('Shop now') }} <x-icon name="arrow-right" class="icon-sm" /></a>
        </div>
    </section>

    <div class="perks">
        @if (settings()->bool('delivery_enabled'))
            <div class="perk"><x-icon name="truck" /> <span>{{ __('Home delivery all over Bangladesh') }}</span></div>
        @endif
        @if (settings()->bool('cod_enabled'))
            <div class="perk"><x-icon name="cash" /> <span>{{ __('Cash on delivery') }}</span></div>
        @endif
        @if (settings()->bool('pickup_enabled'))
            <div class="perk"><x-icon name="store" /> <span>{{ __('Pick up from our shop') }}</span></div>
        @endif
        <div class="perk"><x-icon name="shield" /> <span>{{ __('Genuine products with warranty') }}</span></div>
    </div>

    @if ($featured->isNotEmpty())
        <section class="mt-8">
            <div class="row-between mb-3">
                <h2 class="section-title">{{ __('Featured products') }}</h2>
            </div>
            <div class="grid-products">
                @foreach ($featured as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-8">
        <div class="row-between mb-3">
            <h2 class="section-title">{{ __('New arrivals') }}</h2>
            <a href="{{ route('shop') }}" class="btn btn-ghost btn-sm">{{ __('See all') }} <x-icon name="arrow-right" class="icon-sm" /></a>
        </div>
        @if ($latest->isEmpty())
            <div class="card empty">
                <x-icon name="box" />
                <p class="bold">{{ __('Products are coming soon.') }}</p>
            </div>
        @else
            <div class="grid-products">
                @foreach ($latest as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @endif
    </section>
</div>
