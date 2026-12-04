<div class="container" style="max-width:820px">
    <h1 class="section-title mt-6">{{ __('My account') }}</h1>

    @if (! $loggedIn)
        <div class="card mt-4" style="max-width:460px">
            <div class="card-body stack">
                @if (! $available)
                    <p>{{ __('Account login is not open yet.') }}</p>
                    <p class="muted small">{{ __('You can order without an account and follow your order with its number.') }}</p>
                    <a href="{{ route('track') }}" class="btn"><x-icon name="truck" class="icon-sm" /> {{ __('Track order') }}</a>
                @elseif (! $codeSent)
                    <p class="muted">{{ __('Log in with your mobile number. We send a 6-digit code by SMS. No password needed.') }}</p>
                    <form wire:submit="sendCode" class="stack">
                        <label class="field">
                            <span class="label">{{ __('Mobile number') }}</span>
                            <input type="tel" wire:model="phone" class="input @error('phone') is-invalid @enderror" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel" autofocus>
                            @error('phone')<p class="error">{{ $message }}</p>@enderror
                        </label>
                        <button type="submit" class="btn btn-accent btn-block" wire:loading.attr="disabled">{{ __('Send code') }}</button>
                    </form>
                @else
                    <p>{{ __('We sent a code to :phone.', ['phone' => bn_digits($phone)]) }}</p>
                    <form wire:submit="verify" class="stack">
                        <label class="field">
                            <span class="label">{{ __('6-digit code') }}</span>
                            <input type="text" wire:model="code" class="input @error('code') is-invalid @enderror" inputmode="numeric" maxlength="6" autocomplete="one-time-code" autofocus style="letter-spacing:6px; font-size:20px; text-align:center">
                            @error('code')<p class="error">{{ $message }}</p>@enderror
                        </label>
                        <button type="submit" class="btn btn-accent btn-block" wire:loading.attr="disabled">{{ __('Log in') }}</button>
                    </form>
                    <div class="row-between">
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('codeSent', false)">← {{ __('Change number') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="sendCode">{{ __('Send again') }}</button>
                    </div>
                    @error('phone')<p class="error">{{ $message }}</p>@enderror
                @endif
            </div>
        </div>
    @else
        <div class="card mt-4">
            <div class="card-body row-between wrap">
                <div>
                    <p class="bold">{{ $details['name'] ?? __('Customer') }}</p>
                    <p class="muted small">{{ bn_digits($customerPhone) }}@if ($details['address']) · {{ $details['address'] }}@endif</p>
                </div>
                <button type="button" class="btn btn-light btn-sm" wire:click="logout"><x-icon name="logout" class="icon-sm" /> {{ __('Log out') }}</button>
            </div>
        </div>

        <h2 class="card-title mt-6 mb-3">{{ __('My orders') }}</h2>
        @forelse ($orders as $order)
            <div class="card mb-3" wire:key="my-order-{{ $order->id }}">
                <div class="card-head">
                    <div>
                        <p class="bold">{{ $order->order_no }}</p>
                        <p class="muted small">{{ bn_digits($order->created_at->format('d M Y')) }} · {{ money($order->total) }}</p>
                    </div>
                    <span class="badge badge-{{ $order->status->tone() }}">{{ $order->status->label() }}</span>
                </div>
                <div class="card-body">
                    <p class="small">{{ $order->items->map(fn ($item) => $item->name.' × '.bn_digits($item->quantity))->implode(', ') }}</p>
                    <div class="row wrap mt-3">
                        <a href="{{ route('track', ['order' => $order->order_no, 'phone' => $order->phone]) }}" class="btn btn-sm btn-light"><x-icon name="truck" class="icon-sm" /> {{ $order->status === \App\Enums\OrderStatus::Delivered ? __('Details & review') : __('Track order') }}</a>
                        <button type="button" class="btn btn-sm" wire:click="reorder({{ $order->id }})" wire:loading.attr="disabled"><x-icon name="refresh" class="icon-sm" /> {{ __('Order again') }}</button>
                    </div>
                </div>
            </div>
        @empty
            <div class="card empty">
                <x-icon name="bag" />
                <p class="muted">{{ __('No orders with this number yet.') }}</p>
                <a href="{{ route('shop') }}" class="btn mt-3">{{ __('Start shopping') }}</a>
            </div>
        @endforelse
    @endif
</div>
