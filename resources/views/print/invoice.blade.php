@extends('print.layout')

@section('title', __('Invoice').' '.$order->order_no)

@section('content')
    @php
        $paid = $order->payment_method->isMobile() && $order->payment_verified_at;
        $address = settings()->localized('address');
        $phone = settings()->get('phone');
    @endphp
    <div class="invoice">
        <header class="invoice-head">
            <div>
                @if ($useOstadLogo)
                    <x-ostad-logo size="sm" />
                @else
                    <img src="{{ asset('storage/'.$logo) }}" alt="{{ $siteName }}" class="invoice-logo">
                @endif
                <p class="small mt-2">
                    <b>{{ $siteName }}</b>
                    @if ($address)<br>{{ $address }}@endif
                    @if ($phone)<br>{{ __('Phone') }}: {{ $phone }}@endif
                    <br>{{ preg_replace('#^https?://#', '', url('/')) }}
                </p>
            </div>
            <div class="right">
                <h1 class="invoice-title">{{ __('Invoice') }}</h1>
                <p class="small">
                    <b>{{ $order->order_no }}</b><br>
                    {{ bn_digits($order->created_at->format('d M Y, h:i A')) }}<br>
                    {{ __('Status') }}: {{ $order->status->label() }}
                </p>
            </div>
        </header>

        <section class="invoice-parties">
            <div>
                <p class="muted tiny upper">{{ __('Bill to') }}</p>
                <p><b>{{ $order->customer_name }}</b><br>{{ $order->phone }}@if ($order->address)<br>{{ $order->address }}@endif</p>
            </div>
            <div>
                <p class="muted tiny upper">{{ __('Delivery') }}</p>
                <p>{{ $order->delivery_method->label() }}@if ($order->delivery_area)<br>{{ $order->delivery_area === 'outside' ? __('Outside Dhaka') : __('Inside Dhaka') }}@endif
                    @if ($order->courier_tracking_code)<br>Steadfast: <b>{{ $order->courier_tracking_code }}</b>@endif</p>
            </div>
            <div>
                <p class="muted tiny upper">{{ __('Payment') }}</p>
                <p>{{ $order->payment_method->label() }}@if ($order->transaction_ref)<br>TrxID: {{ $order->transaction_ref }}@endif</p>
            </div>
        </section>

        <table class="invoice-table">
            <thead>
                <tr><th>#</th><th>{{ __('Item') }}</th><th class="right">{{ __('Price') }}</th><th class="right">{{ __('Qty') }}</th><th class="right">{{ __('Total') }}</th></tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ bn_digits($loop->iteration) }}</td>
                        <td>{{ $item->name }}</td>
                        <td class="right nowrap">{{ money($item->unit_price) }}</td>
                        <td class="right">{{ bn_digits($item->quantity) }}</td>
                        <td class="right nowrap">{{ money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="invoice-sum">
            <div class="sum-row"><span>{{ __('Subtotal') }}</span><span>{{ money($order->subtotal) }}</span></div>
            <div class="sum-row"><span>{{ __('Delivery charge') }}</span><span>{{ money($order->delivery_charge) }}</span></div>
            @if ((float) $order->discount > 0)
                <div class="sum-row"><span>{{ __('Discount') }}</span><span>−{{ money($order->discount) }}</span></div>
            @endif
            <div class="sum-row sum-total"><span>{{ __('Total') }}</span><span>{{ money($order->total) }}</span></div>
            @if ($paid)
                <div class="sum-row"><span>{{ __('Paid') }} ({{ $order->payment_method->label() }})</span><span>{{ money($order->total) }}</span></div>
                <div class="sum-row bold"><span>{{ __('Due') }}</span><span>{{ money(0) }}</span></div>
            @else
                <div class="sum-row bold"><span>{{ __('Due') }}</span><span>{{ money($order->total) }}</span></div>
            @endif
        </div>

        <p class="invoice-foot">{{ __('Thank you for shopping with us!') }}</p>
    </div>
@endsection
