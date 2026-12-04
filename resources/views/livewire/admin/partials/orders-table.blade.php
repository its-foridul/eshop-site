@if ($orders->isEmpty())
    <div class="empty"><x-icon name="list" /><p class="muted">{{ __('No orders yet.') }}</p></div>
@else
    @php
        $riskLevels = app(\App\Services\FraudCheck::class)->levels($orders->pluck('phone'));
    @endphp
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('Order') }}</th>
                    <th>{{ __('Customer') }}</th>
                    <th class="hide-mobile">{{ __('Delivery') }}</th>
                    <th class="hide-mobile">{{ __('Payment') }}</th>
                    <th class="right">{{ __('Total') }}</th>
                    <th>{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr class="clickable" onclick="window.location='{{ route('admin.orders.show', $order) }}'" wire:key="o-{{ $order->id }}">
                        <td>
                            <a href="{{ route('admin.orders.show', $order) }}" class="bold">{{ $order->order_no }}</a>
                            <div class="muted tiny">{{ bn_digits($order->created_at->format('d M, h:i A')) }}</div>
                        </td>
                        <td>
                            {{ $order->customer_name }}
                            @if (($riskLevels[$order->phone] ?? 'new') === 'blocked')
                                <span class="badge badge-red" title="{{ __('This number is blocked') }}">⛔</span>
                            @elseif (($riskLevels[$order->phone] ?? 'new') === 'warn')
                                <span class="badge badge-amber" title="{{ __('Careful: many past orders were not received') }}">⚠️ {{ __('Risky') }}</span>
                            @endif
                            <div class="muted tiny">{{ $order->phone }}</div>
                        </td>
                        <td class="hide-mobile">{{ $order->delivery_method->label() }}</td>
                        <td class="hide-mobile">
                            {{ $order->payment_method->label() }}
                            @if ($order->awaitingPaymentCheck())<div><span class="badge badge-amber">{{ __('Check TrxID') }}</span></div>@endif
                        </td>
                        <td class="right nowrap">{{ money($order->total) }}</td>
                        <td>
                            <span class="badge badge-{{ $order->status->tone() }}">{{ $order->status->label() }}</span>
                            @if ($order->status === \App\Enums\OrderStatus::Delivered && ! $order->shop_synced_at)
                                <div><span class="badge badge-red">{{ __('Not in shop') }}</span></div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
