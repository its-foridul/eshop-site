<?php

namespace App\Livewire\Store;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Services\ImageService;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::store')]
class TrackOrder extends Component
{
    use WithFileUploads;

    #[Url(as: 'order', except: '')]
    public string $orderNo = '';

    #[Url(except: '')]
    public string $phone = '';

    public ?Order $order = null;

    public bool $searched = false;

    public function mount(): void
    {
        if ($this->orderNo !== '' && $this->phone !== '') {
            $this->find();
        }
    }

    public function find(): void
    {
        $this->validate([
            'orderNo' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ], [], ['orderNo' => __('Order number'), 'phone' => __('Mobile number')]);

        $key = 'track|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('orderNo', __('Too many tries. Please wait a minute.'));

            return;
        }

        RateLimiter::hit($key, 60);

        $number = strtoupper(trim($this->orderNo));

        if (ctype_digit($number)) {
            $number = config('shop.order_prefix').str_pad($number, 6, '0', STR_PAD_LEFT);
        }

        $this->order = Order::query()
            ->with('items')
            ->where('order_no', $number)
            ->where('phone', app(OrderService::class)->normalizePhone($this->phone))
            ->first();

        $this->searched = true;
    }

    /** Order item the customer is reviewing now. */
    public ?int $reviewItemId = null;

    public int $reviewRating = 5;

    public string $reviewComment = '';

    public ?TemporaryUploadedFile $reviewPhoto = null;

    public function startReview(int $itemId): void
    {
        $this->reset('reviewRating', 'reviewComment', 'reviewPhoto');
        $this->resetValidation();
        $this->reviewItemId = $itemId;
    }

    /**
     * Save a review for a product of this delivered order (one per product per order).
     */
    public function submitReview(ImageService $images): void
    {
        abort_unless($this->order && $this->order->status === OrderStatus::Delivered, 403);

        $item = $this->order->items->firstWhere('id', $this->reviewItemId);
        abort_unless($item && $item->product_id, 404);

        $this->validate([
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewComment' => ['nullable', 'string', 'max:1000'],
            'reviewPhoto' => ['nullable', 'image', 'max:8192'],
        ], [], ['reviewRating' => __('Rating'), 'reviewComment' => __('Comment'), 'reviewPhoto' => __('Photo')]);

        Review::query()->updateOrCreate(
            ['product_id' => $item->product_id, 'order_id' => $this->order->id],
            [
                'name' => $this->order->customer_name,
                'phone' => $this->order->phone,
                'rating' => $this->reviewRating,
                'comment' => trim($this->reviewComment) ?: null,
                'photo_path' => $this->reviewPhoto ? $images->store($this->reviewPhoto, 'reviews', 1000) : null,
                'is_approved' => settings()->bool('reviews_auto_publish'),
            ],
        );

        $this->reset('reviewItemId', 'reviewRating', 'reviewComment', 'reviewPhoto');
        session()->flash('review_ok', settings()->bool('reviews_auto_publish')
            ? __('Thank you! Your review is on the website now.')
            : __('Thank you! Your review will show after a quick check.'));
    }

    public function render(): View
    {
        $reviewed = $this->order
            ? Review::query()->where('order_id', $this->order->id)->pluck('product_id')->all()
            : [];

        return view('livewire.store.track-order', ['reviewed' => $reviewed])->title(__('Track order'));
    }
}
