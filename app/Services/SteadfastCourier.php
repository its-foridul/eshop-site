<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\CourierException;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Books parcels with Steadfast Courier and follows their delivery status.
 * API: https://portal.packzy.com/api/v1 with the Api-Key and Secret-Key from the Steadfast merchant panel.
 */
class SteadfastCourier
{
    public const NAME = 'steadfast';

    /**
     * Public page where the customer can follow the parcel with its tracking code.
     */
    public const TRACKING_PAGE = 'https://steadfast.com.bd/tracking';

    /**
     * Courier statuses that mean the parcel is finished one way or the other.
     *
     * @var list<string>
     */
    public const FINAL_STATUSES = ['delivered', 'partial_delivered', 'cancelled'];

    public function __construct(private Settings $settings, private OrderService $orders) {}

    public function isConfigured(): bool
    {
        return trim((string) $this->settings->get('steadfast_api_key')) !== ''
            && trim((string) $this->settings->get('steadfast_secret_key')) !== '';
    }

    /**
     * Money currently held for the shop at Steadfast (also a quick connection test).
     */
    public function balance(): float
    {
        return (float) ($this->get('/get_balance')['current_balance'] ?? 0);
    }

    /**
     * Whether the order can be handed to the courier now.
     */
    public function canBook(Order $order): bool
    {
        return ! $order->isPickup()
            && ! $order->isWithCourier()
            && in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Packed], true);
    }

    /**
     * Create the parcel at Steadfast and move the order to "Given to courier".
     */
    public function book(Order $order): Order
    {
        if (! $this->canBook($order)) {
            throw ValidationException::withMessages(['courier' => __('Only confirmed or packed home-delivery orders can be sent to the courier.')]);
        }

        $order->loadMissing('items');
        $note = trim(implode(' ', array_filter([(string) $this->settings->get('courier_note'), (string) $order->customer_note])));

        try {
            $answer = $this->request()->post('/create_order', array_filter([
                'invoice' => $order->order_no,
                'recipient_name' => mb_substr($order->customer_name, 0, 100),
                'recipient_phone' => $order->phone,
                'recipient_address' => mb_substr(trim((string) $order->address), 0, 250),
                'cod_amount' => $order->amountToCollect(),
                'note' => $note !== '' ? mb_substr($note, 0, 250) : null,
                'item_description' => mb_substr($order->items->map(fn ($item) => $item->name.' x'.$item->quantity)->implode(', '), 0, 250),
                'total_lot' => (int) $order->items->sum('quantity'),
                'delivery_type' => 0,
            ], fn ($value) => $value !== null));
        } catch (ConnectionException) {
            return $this->failed($order, __('Could not reach Steadfast. Check the internet and try again.'));
        }

        $consignment = $answer->json('consignment');

        if (! $answer->successful() || (int) $answer->json('status') !== 200 || empty($consignment['consignment_id'])) {
            return $this->failed($order, $this->errorText($answer->json(), $answer->status()));
        }

        $order->update([
            'courier' => self::NAME,
            'courier_consignment_id' => (string) $consignment['consignment_id'],
            'courier_tracking_code' => $consignment['tracking_code'] ?? null,
            'courier_status' => $consignment['status'] ?? 'in_review',
            'courier_cod_amount' => $order->amountToCollect(),
            'courier_sent_at' => now(),
            'courier_checked_at' => now(),
            'courier_error' => null,
        ]);

        $order->logs()->create(['user_id' => auth()->id(), 'action' => 'courier_booked', 'note' => 'Steadfast · '.($consignment['tracking_code'] ?? $consignment['consignment_id'])]);

        if ($order->status === OrderStatus::Confirmed) {
            $order = $this->orders->changeStatus($order, OrderStatus::Packed);
        }

        return $this->orders->changeStatus($order, OrderStatus::Shipped);
    }

    /**
     * Ask Steadfast where the parcel is. A delivered parcel marks the order delivered
     * (which saves the sale in the shop software) when that is switched on in Settings.
     */
    public function refresh(Order $order): Order
    {
        if (! $order->isWithCourier() || $order->courier !== self::NAME) {
            return $order;
        }

        $status = (string) ($this->get('/status_by_cid/'.urlencode($order->courier_consignment_id))['delivery_status'] ?? 'unknown');
        $changed = $status !== $order->courier_status;

        $order->update(['courier_status' => $status, 'courier_checked_at' => now()]);

        if ($changed) {
            $order->logs()->create(['user_id' => auth()->id(), 'action' => 'courier_status', 'note' => __('enums.courier.'.$status)]);
        }

        if ($status === 'delivered' && $order->status === OrderStatus::Shipped
            && $this->settings->bool('courier_auto_deliver') && ! $order->awaitingPaymentCheck()) {
            return $this->orders->changeStatus($order, OrderStatus::Delivered);
        }

        return $order->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $path): array
    {
        try {
            $answer = $this->request()->get($path);
        } catch (ConnectionException) {
            throw new CourierException(__('Could not reach Steadfast. Check the internet and try again.'));
        }

        if (! $answer->successful() || (int) $answer->json('status', 200) !== 200) {
            throw new CourierException($this->errorText($answer->json(), $answer->status()));
        }

        return (array) $answer->json();
    }

    private function request(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new CourierException(__('Add your Steadfast API key and secret key in Settings first.'));
        }

        return Http::baseUrl(rtrim((string) $this->settings->get('steadfast_base_url'), '/'))
            ->withHeaders([
                'Api-Key' => trim((string) $this->settings->get('steadfast_api_key')),
                'Secret-Key' => trim((string) $this->settings->get('steadfast_secret_key')),
            ])
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function failed(Order $order, string $error): Order
    {
        $order->update(['courier_error' => mb_substr($error, 0, 500)]);

        throw ValidationException::withMessages(['courier' => $error]);
    }

    /**
     * Readable error from Steadfast's answer (it may be a message or a list of field errors).
     */
    private function errorText(mixed $body, int $httpStatus): string
    {
        if (is_array($body)) {
            $errors = collect($body['errors'] ?? [])->flatten()->filter()->implode(' ');

            if ($errors !== '') {
                return __('Steadfast said: :message', ['message' => $errors]);
            }

            if (! empty($body['message'])) {
                return __('Steadfast said: :message', ['message' => $body['message']]);
            }
        }

        return $httpStatus === 401 || $httpStatus === 403
            ? __('Steadfast did not accept the API key / secret key.')
            : __('Steadfast did not answer properly (error :code).', ['code' => $httpStatus]);
    }
}
