@if ($variant === 'bottom')
    <a href="{{ route('cart') }}" class="{{ request()->routeIs('cart', 'checkout') ? 'is-on' : '' }}">
        <x-icon name="cart" />
        @if ($count > 0)<span class="cart-count">{{ bn_digits($count) }}</span>@endif
        {{ __('Cart') }}
    </a>
@else
    <a href="{{ route('cart') }}" class="s-act cart-link" aria-label="{{ __('Cart') }}" style="position:relative">
        <span style="position:relative; display:grid">
            <x-icon name="cart" />
            @if ($count > 0)<span class="cart-count">{{ bn_digits($count) }}</span>@endif
        </span>
        <span class="s-act-label"><b>{{ __('My cart') }}</b><span class="sub">{{ $count > 0 ? money($total) : __('Empty') }}</span></span>
    </a>
@endif
