<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * SMS through any HTTP SMS gateway (most Bangladeshi gateways work), set in Admin → Settings.
 * The API URL uses placeholders, e.g.
 *   https://bulksmsbd.net/api/smsapi?api_key={api_key}&type=text&number={phone}&senderid={sender}&message={message}
 *
 * Messages are sent after the page has answered, so a slow SMS company never slows the shop.
 */
class SmsService
{
    /**
     * Events an SMS can be sent for, with who gets it.
     *
     * @var array<string, string> event => customer|admin
     */
    public const EVENTS = [
        'order_placed' => 'customer',
        'order_confirmed' => 'customer',
        'order_shipped' => 'customer',
        'order_delivered' => 'customer',
        'order_cancelled' => 'customer',
        'back_in_stock' => 'customer',
        'admin_new_order' => 'admin',
    ];

    public function __construct(private Settings $settings) {}

    public function isConfigured(): bool
    {
        return $this->settings->bool('sms_enabled') && trim((string) $this->settings->get('sms_api_url')) !== '';
    }

    /**
     * @return list<string>
     */
    public function enabledEvents(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->settings->get('sms_events')))));
    }

    public function isEnabledFor(string $event): bool
    {
        return $this->isConfigured() && in_array($event, $this->enabledEvents(), true);
    }

    /**
     * Message text for an event, with {placeholders} filled in.
     *
     * @param  array<string, string|int|float|null>  $values
     */
    public function render(string $event, array $values): string
    {
        $template = (string) ($this->settings->get('sms_tpl_'.$event) ?: config('shop.sms_templates.'.$event, ''));
        $values = ['shop' => $this->settings->localized('site_name'), ...$values];

        return trim(strtr($template, collect($values)->mapWithKeys(fn ($value, $key) => ['{'.$key.'}' => (string) $value])->all()));
    }

    /**
     * SMS to the customer about their order, if that event is switched on.
     */
    public function forOrder(Order $order, string $event): void
    {
        if (! $this->isEnabledFor($event)) {
            return;
        }

        $this->queue($order->phone, $this->render($event, [
            'name' => $order->customer_name,
            'order' => $order->order_no,
            'total' => number_format((float) $order->total, 0),
            'track' => route('track', ['order' => $order->order_no, 'phone' => $order->phone]),
            'reason' => $order->cancel_reason,
        ]), $event);
    }

    /**
     * SMS to the owner's numbers about a new order.
     */
    public function newOrderToAdmin(Order $order): void
    {
        if (! $this->isEnabledFor('admin_new_order')) {
            return;
        }

        $message = $this->render('admin_new_order', [
            'name' => $order->customer_name,
            'order' => $order->order_no,
            'total' => number_format((float) $order->total, 0),
            'phone' => $order->phone,
        ]);

        foreach ($this->adminNumbers() as $number) {
            $this->queue($number, $message, 'admin_new_order');
        }
    }

    public function backInStock(string $phone, Product $product): bool
    {
        if (! $this->isEnabledFor('back_in_stock')) {
            return false;
        }

        $this->queue($phone, $this->render('back_in_stock', [
            'product' => $product->displayName(),
            'link' => route('product', $product),
        ]), 'back_in_stock');

        return true;
    }

    /**
     * @return list<string>
     */
    public function adminNumbers(): array
    {
        return array_values(array_filter(array_map(
            fn ($number) => preg_replace('/\D+/', '', $number),
            preg_split('/[,\s]+/', (string) $this->settings->get('sms_admin_numbers')) ?: [],
        )));
    }

    /**
     * Send after the response (in the browser), or now (artisan, tests).
     */
    public function queue(string $phone, string $message, ?string $event = null): void
    {
        if (app()->runningInConsole()) {
            $this->send($phone, $message, $event);

            return;
        }

        defer(fn () => $this->send($phone, $message, $event));
    }

    /**
     * Send one SMS now and log the answer.
     */
    public function send(string $phone, string $message, ?string $event = null): SmsLog
    {
        $url = trim((string) $this->settings->get('sms_api_url'));

        if (! $this->settings->bool('sms_enabled') || $url === '') {
            return SmsLog::query()->create(['phone' => $phone, 'event' => $event, 'message' => $message, 'status' => 'failed', 'response' => 'SMS is off or has no API URL.']);
        }

        $replacements = [
            '{phone}' => urlencode($this->gatewayPhone($phone)),
            '{message}' => urlencode($message),
            '{api_key}' => urlencode((string) $this->settings->get('sms_api_key')),
            '{sender}' => urlencode((string) $this->settings->get('sms_sender_id')),
        ];

        try {
            $response = Http::timeout(10)->get(strtr($url, $replacements));
            $status = $response->successful() ? 'sent' : 'failed';
            $body = $response->body();
        } catch (Throwable $exception) {
            $status = 'failed';
            $body = $exception->getMessage();
        }

        return SmsLog::query()->create([
            'phone' => $phone,
            'event' => $event,
            'message' => $message,
            'status' => $status,
            'response' => mb_substr((string) $body, 0, 1000),
        ]);
    }

    /**
     * 01711000000 → 8801711000000 (what most Bangladeshi gateways want).
     */
    public function gatewayPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return str_starts_with($digits, '0') ? '88'.$digits : $digits;
    }
}
