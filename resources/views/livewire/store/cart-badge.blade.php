<a href="{{ route('cart') }}" class="icon-btn cart-link" aria-label="{{ __('Cart') }}">
    <x-icon name="cart" />
    @if ($count > 0)
        <span class="cart-count">{{ bn_digits($count) }}</span>
    @endif
</a>
