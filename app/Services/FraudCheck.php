<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\BlockedPhone;
use App\Models\Order;

/**
 * How trustworthy a mobile number is for cash-on-delivery, from this website's own past orders:
 * how many were delivered and how many cancelled (refused, no answer, fake).
 */
class FraudCheck
{
    public function __construct(private Settings $settings) {}

    /**
     * @return array{total: int, delivered: int, cancelled: int, open: int, success_rate: int|null, level: string, blocked: bool}
     *                                                                                                                            level: new | good | warn | blocked
     */
    public function forPhone(string $phone, ?int $exceptOrderId = null): array
    {
        $orders = Order::query()
            ->where('phone', $phone)
            ->when($exceptOrderId, fn ($query) => $query->whereKeyNot($exceptOrderId))
            ->get(['status']);

        $delivered = $orders->where('status', OrderStatus::Delivered)->count();
        $cancelled = $orders->where('status', OrderStatus::Cancelled)->count();
        $blocked = BlockedPhone::isBlocked($phone);
        $finished = $delivered + $cancelled;

        return [
            'total' => $orders->count(),
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'open' => $orders->count() - $finished,
            'success_rate' => $finished > 0 ? (int) round($delivered / $finished * 100) : null,
            'level' => $this->level($delivered, $cancelled, $blocked),
            'blocked' => $blocked,
        ];
    }

    /**
     * Levels for many numbers at once (for order lists), using two queries in total.
     *
     * @param  iterable<string>  $phones
     * @return array<string, string> phone => new | good | warn | blocked
     */
    public function levels(iterable $phones): array
    {
        $phones = collect($phones)->filter()->unique()->values();

        if ($phones->isEmpty()) {
            return [];
        }

        $counts = Order::query()
            ->whereIn('phone', $phones)
            ->whereIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])
            ->selectRaw('phone, status, count(*) as aggregate')
            ->groupBy('phone', 'status')
            ->toBase()
            ->get();

        $blocked = BlockedPhone::query()->whereIn('phone', $phones)->pluck('phone')->flip();

        return $phones->mapWithKeys(function (string $phone) use ($counts, $blocked): array {
            $mine = $counts->where('phone', $phone);

            return [$phone => $this->level(
                (int) $mine->firstWhere('status', OrderStatus::Delivered->value)?->aggregate,
                (int) $mine->firstWhere('status', OrderStatus::Cancelled->value)?->aggregate,
                $blocked->has($phone),
            )];
        })->all();
    }

    private function level(int $delivered, int $cancelled, bool $blocked): string
    {
        $finished = $delivered + $cancelled;

        return match (true) {
            $blocked => 'blocked',
            $finished < max(1, (int) $this->settings->get('fraud_min_orders')) => $cancelled > 0 ? 'warn' : 'new',
            (int) round($delivered / $finished * 100) < (int) $this->settings->get('fraud_warn_success_below') => 'warn',
            default => 'good',
        };
    }
}
