@php
    $selectedPayment = \App\Enums\PaymentMethod::tryFrom($payment_method);
    $payNumber = match ($payment_method) {
        'bkash' => settings()->get('bkash_number'),
        'nagad' => settings()->get('nagad_number'),
        default => null,
    };
@endphp
<div class="container">
    <h1 class="section-title mt-6">{{ __('Checkout') }}</h1>

    <form wire:submit="placeOrder" class="cart-layout">
        <div class="stack" style="--gap:16px">
            @error('cart')<div class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ $message }}</div>@enderror

            {{-- 1. Customer --}}
            <section class="card">
                <div class="card-head"><h2 class="card-title">১. {{ __('Your details') }}</h2></div>
                <div class="card-body form-grid cols-2">
                    <label class="field">
                        <span class="label">{{ __('Name') }} *</span>
                        <input type="text" wire:model="customer_name" class="input @error('customer_name') is-invalid @enderror" autocomplete="name">
                        @error('customer_name')<p class="error">{{ $message }}</p>@enderror
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Mobile number') }} *</span>
                        <input type="tel" wire:model="phone" class="input @error('phone') is-invalid @enderror" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel">
                        @error('phone')<p class="error">{{ $message }}</p>@enderror
                    </label>
                </div>
            </section>

            {{-- 2. Delivery --}}
            <section class="card">
                <div class="card-head"><h2 class="card-title">২. {{ __('How will you get it?') }}</h2></div>
                <div class="card-body stack">
                    <div class="choice cols-2">
                        @foreach ($deliveryOptions as $option)
                            <label class="choice-card {{ $delivery_method === $option->value ? 'is-on' : '' }}">
                                <input type="radio" wire:model.live="delivery_method" value="{{ $option->value }}">
                                <span class="dot"></span>
                                <span>
                                    <span class="bold row"><x-icon :name="$option->value === 'pickup' ? 'store' : 'truck'" class="icon-sm" /> {{ $option->label() }}</span>
                                    <span class="muted small">{{ $option->value === 'pickup' ? __('Collect from our shop, no delivery charge') : __('Courier to your address') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('delivery_method')<p class="error">{{ $message }}</p>@enderror

                    @if ($delivery_method === 'delivery')
                        <div class="choice cols-2">
                            @foreach (['inside' => __('Inside Dhaka'), 'outside' => __('Outside Dhaka')] as $value => $label)
                                <label class="choice-card {{ $delivery_area === $value ? 'is-on' : '' }}">
                                    <input type="radio" wire:model.live="delivery_area" value="{{ $value }}">
                                    <span class="dot"></span>
                                    <span class="grow row-between">
                                        <span class="bold">{{ $label }}</span>
                                        <span class="muted">{{ money(settings()->get($value === 'inside' ? 'delivery_charge_inside' : 'delivery_charge_outside')) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <label class="field">
                            <span class="label">{{ __('Full address') }} *</span>
                            <textarea wire:model="address" rows="2" class="textarea @error('address') is-invalid @enderror" placeholder="{{ __('House, road, area, thana, district') }}" autocomplete="street-address"></textarea>
                            @error('address')<p class="error">{{ $message }}</p>@enderror
                        </label>
                        @if ((float) settings()->get('free_delivery_over') > 0)
                            <p class="hint">{{ __('Free delivery on orders over :amount.', ['amount' => money(settings()->get('free_delivery_over'))]) }}</p>
                        @endif
                    @elseif ($delivery_method === 'pickup' && settings()->localized('pickup_address'))
                        <div class="alert alert-info"><x-icon name="map-pin" class="icon-sm" /> <span><b>{{ __('Pickup from:') }}</b> {{ settings()->localized('pickup_address') }}</span></div>
                    @endif
                </div>
            </section>

            {{-- 3. Payment --}}
            <section class="card">
                <div class="card-head"><h2 class="card-title">৩. {{ __('Payment') }}</h2></div>
                <div class="card-body stack">
                    <div class="choice cols-3">
                        @foreach ($paymentOptions as $option)
                            <label class="choice-card {{ $payment_method === $option->value ? 'is-on' : '' }}">
                                <input type="radio" wire:model.live="payment_method" value="{{ $option->value }}">
                                <span class="dot"></span>
                                <span class="bold">{{ $option->value === 'cod' && $delivery_method === 'pickup' ? __('Pay at the shop') : $option->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method')<p class="error">{{ $message }}</p>@enderror

                    @if ($selectedPayment?->isMobile())
                        <div class="pay-box">
                            <p class="small">{{ __(':method (Personal) number', ['method' => $selectedPayment->label()]) }}</p>
                            <div class="row-between">
                                <span class="pay-number">{{ $payNumber }}</span>
                                <button type="button" class="btn btn-light btn-sm" x-data x-on:click="navigator.clipboard?.writeText('{{ $payNumber }}'); $el.innerText = '✓'">{{ __('Copy') }}</button>
                            </div>
                            <p class="mt-2 small"><b>{{ __('Amount to send:') }} {{ money($total) }}</b></p>
                            <p class="mt-1 small">{{ settings()->localized('mobile_payment_note') }}</p>
                        </div>
                        <div class="form-grid cols-2">
                            <label class="field">
                                <span class="label">{{ __('Number you sent from') }} *</span>
                                <input type="tel" wire:model="payer_number" class="input @error('payer_number') is-invalid @enderror" placeholder="01XXXXXXXXX" inputmode="tel">
                                @error('payer_number')<p class="error">{{ $message }}</p>@enderror
                            </label>
                            <label class="field">
                                <span class="label">{{ __('Transaction ID (TrxID)') }} *</span>
                                <input type="text" wire:model="transaction_ref" class="input @error('transaction_ref') is-invalid @enderror" placeholder="8N7A6B5C4D" style="text-transform:uppercase">
                                @error('transaction_ref')<p class="error">{{ $message }}</p>@enderror
                            </label>
                        </div>
                    @endif

                    <label class="field">
                        <span class="label">{{ __('Note (optional)') }}</span>
                        <textarea wire:model="customer_note" rows="2" class="textarea" placeholder="{{ __('Phone model, colour, best time to call…') }}"></textarea>
                    </label>
                </div>
            </section>
        </div>

        <aside class="card sticky-side">
            <div class="card-body">
                <h2 class="card-title mb-3">{{ __('Order summary') }}</h2>
                @foreach ($lines as $line)
                    @php
                        $item = $line['product'];
                        $photo = $line['variant']?->image?->url() ?? $item->imageUrl();
                    @endphp
                    <div class="sum-line" wire:key="sum-{{ $line['key'] }}">
                        <span class="cart-thumb">@if ($photo)<img src="{{ $photo }}" alt="">@else<x-icon name="image" style="color:#9ca3af" />@endif</span>
                        <div class="grow">
                            <div class="row-between" style="align-items:flex-start">
                                <span class="small bold" style="line-height:1.35">{{ $item->displayName() }}@if ($line['variant'])<span class="cart-variant">{{ $line['variant']->label() }}</span>@endif</span>
                                <button type="button" class="icon-btn" style="width:28px;height:28px;flex:none" wire:click="remove('{{ $line['key'] }}')" aria-label="{{ __('Remove') }}"><x-icon name="trash" class="icon-sm" /></button>
                            </div>
                            <div class="row-between mt-1">
                                <div class="qty qty-sm">
                                    <button type="button" wire:click="setQuantity('{{ $line['key'] }}', {{ $line['quantity'] - 1 }})" @disabled($line['quantity'] <= 1) aria-label="{{ __('Less') }}">−</button>
                                    <input type="number" value="{{ $line['quantity'] }}" min="1" max="{{ $line['max'] }}" wire:change="setQuantity('{{ $line['key'] }}', $event.target.value)" aria-label="{{ __('Quantity') }}">
                                    <button type="button" wire:click="setQuantity('{{ $line['key'] }}', {{ $line['quantity'] + 1 }})" @disabled($line['quantity'] >= $line['max']) aria-label="{{ __('More') }}">+</button>
                                </div>
                                <span class="nowrap bold">{{ money($line['total']) }}</span>
                            </div>
                            @if ($line['quantity'] > $line['max'])
                                <p class="stock-low tiny">{{ __('Only :qty left in stock.', ['qty' => bn_digits($line['max'])]) }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
                {{-- Coupon --}}
                <div class="coupon-box mt-3">
                    @if ($quote['coupon'])
                        <div class="coupon-applied">
                            <span>🎟️ <b>{{ $quote['coupon']->code }}</b> · {{ $quote['coupon']->label() }}</span>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="removeCoupon">✕ {{ __('Remove') }}</button>
                        </div>
                    @else
                        <div class="coupon-form" x-data="{ show: @js($errors->has('coupon_code')) }">
                            <button type="button" class="btn btn-ghost btn-sm" x-show="! show" x-on:click="show = true">🎟️ {{ __('Have a coupon code?') }}</button>
                            <div x-show="show" x-cloak class="row">
                                <input type="text" wire:model="couponInput" wire:keydown.enter.prevent="applyCoupon" class="input" placeholder="{{ __('Coupon code') }}" style="text-transform:uppercase; min-height:40px">
                                <button type="button" class="btn btn-light" wire:click="applyCoupon" wire:loading.attr="disabled" wire:target="applyCoupon">{{ __('Apply') }}</button>
                            </div>
                        </div>
                    @endif
                    @error('coupon_code')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div class="sum-row" style="border-top:1px solid var(--line); margin-top:10px; padding-top:10px"><span>{{ __('Subtotal') }}</span><span>{{ money($subtotal) }}</span></div>
                @foreach ($quote['bundles'] as $offer)
                    <div class="sum-row discount-row"><span>🎁 {{ $offer['bundle']->label() }}@if ($offer['sets'] > 1) × {{ bn_digits($offer['sets']) }}@endif</span><span>−{{ money($offer['discount']) }}</span></div>
                @endforeach
                @if ($quote['coupon_discount'] > 0)
                    <div class="sum-row discount-row"><span>🎟️ {{ __('Coupon :code', ['code' => $quote['coupon']->code]) }}</span><span>−{{ money($quote['coupon_discount']) }}</span></div>
                @endif
                <div class="sum-row"><span>{{ __('Delivery charge') }}</span><span>{{ $deliveryCharge > 0 ? money($deliveryCharge) : __('Free') }}</span></div>
                <div class="sum-row sum-total"><span>{{ __('Total') }}</span><span>{{ money($total) }}</span></div>
                @if ($quote['discount'] > 0)
                    <p class="saving-note">🎉 {{ __('You save :amount on this order', ['amount' => money($quote['discount'])]) }}</p>
                @endif

                <button type="submit" class="btn btn-accent btn-lg btn-block mt-4" wire:loading.attr="disabled" wire:target="placeOrder">
                    <span wire:loading.remove wire:target="placeOrder">{{ __('Place order') }}</span>
                    <span wire:loading wire:target="placeOrder">{{ __('Please wait…') }}</span>
                </button>
                <p class="hint center mt-2">{{ __('We will call you to confirm the order.') }}</p>
            </div>
        </aside>
    </form>
</div>
