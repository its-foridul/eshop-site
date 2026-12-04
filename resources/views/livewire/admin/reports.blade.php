<div class="stack" style="--gap:16px">
    {{-- Period --}}
    <div class="card">
        <div class="card-body row wrap" style="align-items:flex-end">
            <label class="field" style="min-width:180px">
                <span class="label">{{ __('Period') }}</span>
                <select wire:model.live="period" class="input">
                    @foreach ($periods as $value)
                        <option value="{{ $value }}">{{ __('enums.period.'.$value) }}</option>
                    @endforeach
                </select>
            </label>
            @if ($period === 'custom')
                <label class="field"><span class="label">{{ __('From') }}</span><input type="date" wire:model.live="from" class="input"></label>
                <label class="field"><span class="label">{{ __('To') }}</span><input type="date" wire:model.live="to" class="input"></label>
            @endif
            <p class="muted small" style="margin:0 0 10px">{{ bn_digits($start->format('d M Y')) }} – {{ bn_digits($end->format('d M Y')) }}</p>
        </div>
    </div>

    {{-- Headline numbers --}}
    <div class="stats">
        <div class="stat">
            <p class="label">{{ __('Sales (delivered)') }}</p>
            <p class="value">{{ money($summary['sales']) }}</p>
            <p class="muted tiny">{{ __(':count order(s)', ['count' => bn_digits($summary['delivered'])]) }}</p>
        </div>
        <div class="stat">
            <p class="label">{{ __('Products sold for') }}</p>
            <p class="value">{{ money($summary['product_sales']) }}</p>
            <p class="muted tiny">{{ __('Without delivery charge') }}</p>
        </div>
        <div class="stat">
            <p class="label">{{ __('Average order') }}</p>
            <p class="value">{{ money(round($summary['average'])) }}</p>
        </div>
        <div class="stat">
            <p class="label">{{ __('Orders placed') }}</p>
            <p class="value">{{ bn_digits($summary['placed']) }}</p>
        </div>
        <div class="stat">
            <p class="label">{{ __('Delivery charges') }}</p>
            <p class="value">{{ money($summary['delivery_charges']) }}</p>
        </div>
        <div class="stat">
            <p class="label">{{ __('Discounts given') }}</p>
            <p class="value">{{ money($summary['discounts']) }}</p>
        </div>
        <div class="stat">
            <p class="label">{{ __('Cancelled') }}</p>
            <p class="value" @if (($summary['cancel_rate'] ?? 0) >= 30) style="color:var(--danger)" @endif>{{ bn_digits($summary['cancelled']) }}</p>
            @if ($summary['cancel_rate'] !== null)<p class="muted tiny">{{ __(':rate% of finished orders', ['rate' => bn_digits($summary['cancel_rate'])]) }}</p>@endif
        </div>
    </div>

    {{-- Sales chart --}}
    <section class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $chart['by'] === 'month' ? __('Sales by month') : __('Sales by day') }}</h2>
            <span class="muted small">{{ __('Highest: :amount', ['amount' => money($chart['max'])]) }}</span>
        </div>
        <div class="card-body">
            @if ($chart['max'] <= 0)
                <p class="muted">{{ __('No delivered orders in this period.') }}</p>
            @else
                <div class="bar-chart" role="img" aria-label="{{ $chart['by'] === 'month' ? __('Sales by month') : __('Sales by day') }}">
                    <div class="bar-grid"><span>{{ money($chart['max']) }}</span><span>{{ money(round($chart['max'] / 2)) }}</span><span>{{ money(0) }}</span></div>
                    <div class="bar-plot">
                        @foreach ($chart['bars'] as $bar)
                            <div class="bar-col" tabindex="0">
                                <div class="bar" style="height: {{ $bar['amount'] > 0 ? max(2, round($bar['amount'] / $chart['max'] * 100, 1)) : 0 }}%"></div>
                                <div class="bar-tip"><b>{{ $bar['title'] }}</b><br>{{ money($bar['amount']) }} · {{ __(':count order(s)', ['count' => bn_digits($bar['orders'])]) }}</div>
                                @if (count($chart['bars']) <= 16 || $loop->first || $loop->last || $loop->iteration % 5 === 0)
                                    <span class="bar-label">{{ $bar['label'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                <details class="mt-3">
                    <summary class="small" style="cursor:pointer">{{ __('Show as table') }}</summary>
                    <div class="table-wrap mt-2">
                        <table class="table">
                            <thead><tr><th>{{ $chart['by'] === 'month' ? __('Month') : __('Date') }}</th><th class="right">{{ __('Orders') }}</th><th class="right">{{ __('Sales') }}</th></tr></thead>
                            <tbody>
                                @foreach ($chart['bars'] as $bar)
                                    @if ($bar['orders'] > 0)
                                        <tr><td>{{ $bar['title'] }}</td><td class="right">{{ bn_digits($bar['orders']) }}</td><td class="right">{{ money($bar['amount']) }}</td></tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
        </div>
    </section>

    <div class="form-grid cols-2" style="align-items:start">
        {{-- Best sellers --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Best-selling products') }}</h2></div>
            @if ($topProducts->isEmpty())
                <div class="card-body"><p class="muted">{{ __('No delivered orders in this period.') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>{{ __('Product') }}</th><th class="right">{{ __('Qty') }}</th><th class="right">{{ __('Sales') }}</th></tr></thead>
                        <tbody>
                            @foreach ($topProducts as $row)
                                <tr><td>{{ $row->name }}</td><td class="right">{{ bn_digits((int) $row->quantity) }}</td><td class="right nowrap">{{ money($row->amount) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="stack" style="--gap:16px">
            @foreach ([__('Payment') => $payments, __('Delivery') => $deliveries] as $heading => $rows)
                <section class="card">
                    <div class="card-head"><h2 class="card-title">{{ $heading }}</h2></div>
                    <div class="card-body stack">
                        @forelse ($rows as $row)
                            <div>
                                <div class="row-between small"><span class="bold">{{ $row['label'] }}</span><span>{{ bn_digits($row['orders']) }} · {{ money($row['amount']) }} · {{ bn_digits($row['share']) }}%</span></div>
                                <div class="share-track"><div class="share-fill" style="width: {{ $row['share'] }}%"></div></div>
                            </div>
                        @empty
                            <p class="muted">{{ __('No delivered orders in this period.') }}</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>

    <p class="muted small">{{ __('Sales count orders on the day they were delivered. For profit (buying cost), see the reports in the shop software, where online sales are saved too.') }}</p>
</div>
