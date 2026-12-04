@extends('print.layout')

@section('title', __('Parcel labels'))

@section('hint', __(':count label(s). Each label is 100 × 75 mm; on A4 paper several fit on one page.', ['count' => bn_digits($orders->count())]))

@section('content')
    @php
        $shopPhone = settings()->get('phone');
    @endphp
    @if ($orders->isEmpty())
        <p class="muted" style="padding:24px">{{ __('No packed home-delivery orders to print.') }}</p>
    @endif
    <div class="labels">
        @foreach ($orders as $order)
            <div class="parcel-label">
                <div class="label-top">
                    <span><b>{{ $siteName }}</b>@if ($shopPhone) · {{ $shopPhone }}@endif</span>
                    <b class="label-no">{{ $order->order_no }}</b>
                </div>
                <div class="label-to">
                    <span class="tiny upper muted">{{ __('To') }}</span>
                    <b class="label-name">{{ $order->customer_name }}</b>
                    <b class="label-phone">{{ $order->phone }}</b>
                    <span class="label-address">{{ $order->address }}</span>
                </div>
                <div class="label-bottom">
                    <div>
                        <span class="tiny upper muted">{{ $order->amountToCollect() > 0 ? __('Collect (COD)') : __('Paid — collect nothing') }}</span>
                        <b class="label-cod">{{ money($order->amountToCollect()) }}</b>
                    </div>
                    <div class="right small">
                        {{ __(':count item(s)', ['count' => bn_digits($order->items->sum('quantity'))]) }}
                        @if ($order->courier_tracking_code)<br>Steadfast <b>{{ $order->courier_tracking_code }}</b>@endif
                        @if ($order->delivery_area)<br>{{ $order->delivery_area === 'outside' ? __('Outside Dhaka') : __('Inside Dhaka') }}@endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
