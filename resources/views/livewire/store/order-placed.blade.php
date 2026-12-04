<div class="container" style="max-width:680px">
    <div class="card mt-6">
        <div class="card-body center">
            <div style="width:64px;height:64px;border-radius:50%;background:var(--ok-soft);color:var(--ok);display:grid;place-items:center;margin:8px auto 12px">
                <x-icon name="check" style="width:34px;height:34px" />
            </div>
            <h1 class="section-title">{{ __('Thank you! Your order is placed.') }}</h1>
            <p class="muted mt-2">{{ __('Order number') }}</p>
            <p style="font-size:26px; font-weight:700; letter-spacing:1px">{{ $order->order_no }}</p>
            <p class="mt-2">{{ __('We will call you on :phone to confirm.', ['phone' => bn_digits($order->phone)]) }}</p>
            @if ($order->payment_method->isMobile())
                <div class="alert alert-info mt-4" style="text-align:left">{{ __('We will check your :method payment (TrxID :trx) and confirm.', ['method' => $order->payment_method->label(), 'trx' => $order->transaction_ref]) }}</div>
            @endif
        </div>
        <div class="card-body" style="border-top:1px solid var(--line)">
            @foreach ($order->items as $item)
                <div class="row-between small" style="padding:4px 0">
                    <span>{{ $item->name }} <span class="muted">× {{ bn_digits($item->quantity) }}</span></span>
                    <span>{{ money($item->line_total) }}</span>
                </div>
            @endforeach
            <div class="sum-row small"><span>{{ __('Delivery charge') }}</span><span>{{ money($order->delivery_charge) }}</span></div>
            @if ((float) $order->discount > 0)<div class="sum-row discount-row"><span>{{ __('Discount') }}@if ($order->coupon_code)<span> · {{ $order->coupon_code }}</span>@endif</span><span>−{{ money($order->discount) }}</span></div>@endif
            <div class="sum-row sum-total"><span>{{ __('Total') }}</span><span>{{ money($order->total) }}</span></div>
            <p class="muted small mt-2">{{ $order->delivery_method->label() }} · {{ $order->payment_method->label() }}</p>
        </div>
    </div>
    <div class="row wrap mt-4" style="justify-content:center">
        <a href="{{ route('track', ['order' => $order->order_no, 'phone' => $order->phone]) }}" class="btn"><x-icon name="truck" class="icon-sm" /> {{ __('Track order') }}</a>
        <a href="{{ route('shop') }}" class="btn btn-light">{{ __('Continue shopping') }}</a>
    </div>
</div>
