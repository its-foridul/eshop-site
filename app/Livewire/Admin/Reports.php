<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Online sales report: money from delivered orders, cancellations, payment and delivery
 * split, best-selling products and a day-by-day chart for the chosen period.
 */
#[Layout('layouts::admin')]
class Reports extends Component
{
    use RequiresArea;

    public const PERIODS = ['today', 'yesterday', '7d', '30d', 'month', 'last_month', 'year', 'custom'];

    #[Url(except: '30d')]
    public string $period = '30d';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function updatedPeriod(): void
    {
        if ($this->period !== 'custom') {
            $this->reset('from', 'to');
        }
    }

    /**
     * Start and end of the chosen period.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(): array
    {
        $today = today();

        [$start, $end] = match ($this->period) {
            'today' => [$today, $today],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            '7d' => [$today->copy()->subDays(6), $today],
            'month' => [$today->copy()->startOfMonth(), $today],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'year' => [$today->copy()->startOfYear(), $today],
            'custom' => [$this->parseDate($this->from) ?? $today->copy()->subDays(29), $this->parseDate($this->to) ?? $today],
            default => [$today->copy()->subDays(29), $today],
        };

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start->copy()->startOfDay(), $end->copy()->endOfDay()];
    }

    protected function area(): string
    {
        return 'sales';
    }

    public function render(): View
    {
        [$start, $end] = $this->range();

        $delivered = Order::query()
            ->where('status', OrderStatus::Delivered)
            ->whereBetween('delivered_at', [$start, $end])
            ->get(['id', 'delivered_at', 'subtotal', 'discount', 'delivery_charge', 'total', 'payment_method', 'delivery_method']);

        $placed = Order::query()->whereBetween('created_at', [$start, $end])->count();
        $cancelled = Order::query()->where('status', OrderStatus::Cancelled)->whereBetween('cancelled_at', [$start, $end])->count();
        $finished = $delivered->count() + $cancelled;

        $sales = (float) $delivered->sum('total');
        $deliveryCharges = (float) $delivered->sum('delivery_charge');

        return view('livewire.admin.reports', [
            'start' => $start,
            'end' => $end,
            'summary' => [
                'sales' => $sales,
                'product_sales' => $sales - $deliveryCharges,
                'delivery_charges' => $deliveryCharges,
                'discounts' => (float) $delivered->sum('discount'),
                'delivered' => $delivered->count(),
                'placed' => $placed,
                'cancelled' => $cancelled,
                'cancel_rate' => $finished > 0 ? (int) round($cancelled / $finished * 100) : null,
                'average' => $delivered->isNotEmpty() ? $sales / $delivered->count() : 0,
            ],
            'chart' => $this->chart($delivered, $start, $end),
            'payments' => $this->split($delivered, fn (Order $order) => $order->payment_method->label()),
            'deliveries' => $this->split($delivered, fn (Order $order) => $order->delivery_method->label()),
            'topProducts' => OrderItem::query()
                ->whereIn('order_id', $delivered->pluck('id'))
                ->selectRaw('shop_product_id, max(name) as name, sum(quantity) as quantity, sum(line_total) as amount')
                ->groupBy('shop_product_id')
                ->orderByDesc('amount')
                ->limit(10)
                ->get(),
            'periods' => self::PERIODS,
        ])->title(__('Sales report'));
    }

    /**
     * Sales per day (or per month for periods longer than about two months).
     *
     * @param  Collection<int, Order>  $orders
     * @return array{by: string, bars: list<array{label: string, title: string, amount: float, orders: int}>, max: float}
     */
    private function chart(Collection $orders, Carbon $start, Carbon $end): array
    {
        $byMonth = $start->diffInDays($end) > 62;
        $bars = [];
        $cursor = $start->copy();

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $byMonth ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $bars[$key] = [
                'label' => bn_digits($byMonth ? $cursor->format('M') : $cursor->format('j')),
                'title' => bn_digits($byMonth ? $cursor->format('M Y') : $cursor->format('d M Y')),
                'amount' => 0.0,
                'orders' => 0,
            ];
            $byMonth ? $cursor->addMonthNoOverflow()->startOfMonth() : $cursor->addDay();
        }

        foreach ($orders as $order) {
            $key = $order->delivered_at->format($byMonth ? 'Y-m' : 'Y-m-d');

            if (isset($bars[$key])) {
                $bars[$key]['amount'] += (float) $order->total;
                $bars[$key]['orders']++;
            }
        }

        return [
            'by' => $byMonth ? 'month' : 'day',
            'bars' => array_values($bars),
            'max' => max([0.0, ...array_column($bars, 'amount')]),
        ];
    }

    /**
     * Count and money per group (payment method, delivery method).
     *
     * @param  Collection<int, Order>  $orders
     * @return list<array{label: string, orders: int, amount: float, share: int}>
     */
    private function split(Collection $orders, callable $groupBy): array
    {
        $total = max(1, $orders->count());

        return $orders->groupBy($groupBy)
            ->map(fn (Collection $group, string $label) => [
                'label' => $label,
                'orders' => $group->count(),
                'amount' => (float) $group->sum('total'),
                'share' => (int) round($group->count() / $total * 100),
            ])
            ->sortByDesc('orders')
            ->values()
            ->all();
    }

    private function parseDate(string $value): ?Carbon
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::createFromFormat('Y-m-d', $value)->startOfDay() : null;
    }
}
