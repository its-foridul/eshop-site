<div class="container">
    <h1 class="section-title mt-6">{{ __('Your cart') }}</h1>

    @if ($lines->isEmpty())
        <div class="card empty mt-4">
            <x-icon name="cart" />
            <p class="bold">{{ __('Your cart is empty.') }}</p>
            <a href="{{ route('shop') }}" class="btn mt-4">{{ __('Start shopping') }}</a>
        </div>
    @else
        <div class="cart-layout">
            <div class="card">
                <div class="card-body" style="padding-top:4px; padding-bottom:4px">
                    @foreach ($lines as $line)
                        @php($p = $line['product'])
                        @php($photo = $line['variant']?->image?->url() ?? $p->imageUrl())
                        <div class="cart-line" wire:key="line-{{ $line['key'] }}">
                            <a href="{{ route('product', $p) }}" class="cart-thumb">
                                @if ($photo)<img src="{{ $photo }}" alt="">@else<x-icon name="image" style="color:#9ca3af" />@endif
                            </a>
                            <div class="grow">
                                <div class="row-between" style="align-items:flex-start">
                                    <a href="{{ route('product', $p) }}" class="bold">{{ $p->displayName() }}@if ($line['variant'])<span class="cart-variant">{{ $line['variant']->label() }}</span>@endif</a>
                                    <button type="button" class="icon-btn" style="width:32px;height:32px" wire:click="remove('{{ $line['key'] }}')" aria-label="{{ __('Remove') }}"><x-icon name="trash" class="icon-sm" /></button>
                                </div>
                                <p class="muted small">{{ money($line['price']) }} × {{ bn_digits($line['quantity']) }}</p>
                                @if ($line['max'] < 1)
                                    <p class="stock-out">{{ __('Out of stock now. Please remove it.') }}</p>
                                @elseif ($line['quantity'] > $line['max'])
                                    <p class="stock-low">{{ __('Only :qty left in stock.', ['qty' => bn_digits($line['max'])]) }}</p>
                                @endif
                                <div class="row-between mt-2">
                                    <div class="qty qty-sm">
                                        <button type="button" wire:click="setQuantity('{{ $line['key'] }}', {{ $line['quantity'] - 1 }})" @disabled($line['quantity'] <= 1) aria-label="{{ __('Less') }}">−</button>
                                        <input type="number" value="{{ $line['quantity'] }}" min="1" wire:change="setQuantity('{{ $line['key'] }}', $event.target.value)" aria-label="{{ __('Quantity') }}">
                                        <button type="button" wire:click="setQuantity('{{ $line['key'] }}', {{ $line['quantity'] + 1 }})" @disabled($line['quantity'] >= $line['max']) aria-label="{{ __('More') }}">+</button>
                                    </div>
                                    <span class="bold">{{ money($line['total']) }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <aside class="card sticky-side">
                <div class="card-body">
                    <h2 class="card-title mb-3">{{ __('Order summary') }}</h2>
                    <div class="sum-row"><span>{{ __('Subtotal') }}</span><span>{{ money($subtotal) }}</span></div>
                    @foreach ($quote['bundles'] as $offer)
                        <div class="sum-row discount-row"><span>🎁 {{ $offer['bundle']->label() }}</span><span>−{{ money($offer['discount']) }}</span></div>
                    @endforeach
                    <div class="sum-row muted small"><span>{{ __('Delivery charge') }}</span><span>{{ __('Calculated at checkout') }}</span></div>
                    <div class="sum-row sum-total"><span>{{ __('Total') }}</span><span>{{ money($quote['total']) }}</span></div>
                    <p class="hint center">🎟️ {{ __('Have a coupon? Enter it at checkout.') }}</p>
                    @if ($hasProblems)
                        <div class="alert alert-warn mt-3">{{ __('Please fix the stock problems in your cart first.') }}</div>
                    @endif
                    <a href="{{ $hasProblems ? '#' : route('checkout') }}" class="btn btn-lg btn-block mt-4" @if ($hasProblems) aria-disabled="true" style="opacity:.55; pointer-events:none" @endif>
                        {{ __('Proceed to checkout') }} <x-icon name="arrow-right" class="icon-sm" />
                    </a>
                    <a href="{{ route('shop') }}" class="btn btn-ghost btn-block mt-2">{{ __('Continue shopping') }}</a>
                </div>
            </aside>
        </div>
    @endif
</div>
