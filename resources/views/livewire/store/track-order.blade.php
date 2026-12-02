<div class="container" style="max-width:680px">
    <h1 class="section-title mt-6">{{ __('Track your order') }}</h1>

    <form wire:submit="find" class="card mt-4">
        <div class="card-body form-grid cols-2">
            <label class="field">
                <span class="label">{{ __('Order number') }}</span>
                <input type="text" wire:model="orderNo" class="input @error('orderNo') is-invalid @enderror" placeholder="WEB-000123">
                @error('orderNo')<p class="error">{{ $message }}</p>@enderror
            </label>
            <label class="field">
                <span class="label">{{ __('Mobile number') }}</span>
                <input type="tel" wire:model="phone" class="input @error('phone') is-invalid @enderror" placeholder="01XXXXXXXXX" inputmode="tel">
                @error('phone')<p class="error">{{ $message }}</p>@enderror
            </label>
            <div class="span-2">
                <button type="submit" class="btn btn-block" wire:loading.attr="disabled"><x-icon name="search" class="icon-sm" /> {{ __('Find order') }}</button>
            </div>
        </div>
    </form>

    @if ($searched && ! $order)
        <div class="alert alert-err mt-4">{{ __('No order found with this number and mobile. Please check and try again.') }}</div>
    @endif

    @if ($order)
        @php $cancelled = $order->status === \App\Enums\OrderStatus::Cancelled; @endphp
        <div class="card mt-4">
            <div class="card-head">
                <div>
                    <p class="bold">{{ $order->order_no }}</p>
                    <p class="muted small">{{ bn_digits($order->created_at->format('d M Y, h:i A')) }}</p>
                </div>
                <span class="badge badge-{{ $order->status->tone() }}">{{ $order->status->label() }}</span>
            </div>
            <div class="card-body">
                @if ($cancelled)
                    <div class="alert alert-err">{{ __('This order was cancelled.') }}
                        @if ($order->cancel_reason)
                            <span>— {{ $order->cancel_reason }}</span>
                        @endif</div>
                @else
                    @php
                        $steps = \App\Enums\OrderStatus::track($order->isPickup());
                        $currentIndex = array_search($order->status, $steps, true);
                    @endphp
                    <ol class="timeline">
                        @foreach ($steps as $i => $step)
                            @php $at = $order->reachedAt($step); @endphp
                            <li class="{{ $i < $currentIndex || $order->status === \App\Enums\OrderStatus::Delivered ? 'done' : ($i === $currentIndex ? 'now' : '') }}">
                                <span class="tl-dot">@if ($i <= $currentIndex)<x-icon name="check" class="icon-sm" style="width:13px;height:13px" />@endif</span>
                                <p class="bold">{{ $step === \App\Enums\OrderStatus::Delivered && $order->isPickup() ? __('Picked up') : $step->label() }}</p>
                                @if ($at && $i <= $currentIndex)<p class="muted small">{{ bn_digits($at->format('d M, h:i A')) }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                    @if ($order->awaitingPaymentCheck())
                        <div class="alert alert-warn">{{ __('Your :method payment is being checked.', ['method' => $order->payment_method->label()]) }}</div>
                    @endif
                @endif
            </div>
            <div class="card-body" style="border-top:1px solid var(--line)">
                @foreach ($order->items as $item)
                    <div class="row-between small" style="padding:4px 0">
                        <span>{{ $item->name }} <span class="muted">× {{ bn_digits($item->quantity) }}</span></span>
                        <span>{{ money($item->line_total) }}</span>
                    </div>
                @endforeach
                <div class="sum-row sum-total"><span>{{ __('Total') }}</span><span>{{ money($order->total) }}</span></div>
            </div>
        </div>
    @endif
</div>
