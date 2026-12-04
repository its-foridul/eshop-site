<?php

namespace App\Livewire\Admin;

use App\Models\CheckoutDraft;
use App\Models\StockAlert;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Customers to call: checkouts left unfinished, and people waiting for a product to come back.
 */
#[Layout('layouts::admin')]
class FollowUps extends Component
{
    use RequiresArea;

    /** Minutes after the last change before a checkout counts as left unfinished. */
    public const LEFT_AFTER_MINUTES = 30;

    #[Url]
    public string $tab = 'unfinished';

    #[Url(as: 'show', except: 'open')]
    public string $show = 'open';

    public function markContacted(int $id, string $note = ''): void
    {
        CheckoutDraft::query()->findOrFail($id)->update([
            'contacted_at' => now(),
            'note' => mb_substr(trim($note), 0, 255) ?: null,
        ]);
    }

    public function deleteDraft(int $id): void
    {
        CheckoutDraft::query()->findOrFail($id)->delete();
    }

    public function markAlertDone(int $id): void
    {
        StockAlert::query()->findOrFail($id)->update(['notified_at' => now()]);
    }

    public function deleteAlert(int $id): void
    {
        StockAlert::query()->findOrFail($id)->delete();
    }

    /**
     * Unfinished checkouts that still need a call.
     */
    public static function openDraftCount(): int
    {
        return CheckoutDraft::query()
            ->whereNull('order_id')
            ->whereNull('contacted_at')
            ->where('updated_at', '<=', now()->subMinutes(self::LEFT_AFTER_MINUTES))
            ->count();
    }

    protected function area(): string
    {
        return 'orders';
    }

    public function render(): View
    {
        $drafts = CheckoutDraft::query()
            ->whereNull('order_id')
            ->where('updated_at', '<=', now()->subMinutes(self::LEFT_AFTER_MINUTES))
            ->when($this->show === 'open', fn ($q) => $q->whereNull('contacted_at'))
            ->when($this->show === 'contacted', fn ($q) => $q->whereNotNull('contacted_at'))
            ->latest('updated_at')
            ->limit(100)
            ->get();

        $alerts = StockAlert::query()
            ->with('product')
            ->when($this->show === 'open', fn ($q) => $q->whereNull('notified_at'))
            ->when($this->show === 'contacted', fn ($q) => $q->whereNotNull('notified_at'))
            ->orderByRaw('back_in_stock_at IS NULL')
            ->latest('back_in_stock_at')
            ->latest('id')
            ->limit(200)
            ->get();

        return view('livewire.admin.follow-ups', [
            'drafts' => $drafts,
            'alerts' => $alerts,
            'openDrafts' => self::openDraftCount(),
            'readyAlerts' => StockAlert::query()->whereNull('notified_at')->whereNotNull('back_in_stock_at')->count(),
        ])->title(__('Follow-ups'));
    }
}
