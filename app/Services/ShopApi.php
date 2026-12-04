<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to the shop software (retail-shop) through its eshop API.
 */
class ShopApi
{
    public function isConfigured(): bool
    {
        return filled(config('shop.api_url')) && filled(config('shop.api_token'));
    }

    /**
     * @return array{shop_name: string|null, branch: array{id: int, name: string}}
     */
    public function ping(): array
    {
        return $this->send(fn (PendingRequest $http) => $http->get('/api/eshop/ping'))->json();
    }

    /**
     * Shop products for the admin to pick from.
     *
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, total: int}}
     */
    public function products(string $search = '', int $page = 1, ?int $categoryId = null, int $perPage = 20): array
    {
        return $this->send(fn (PendingRequest $http) => $http->get('/api/eshop/products', array_filter([
            'search' => $search,
            'page' => $page,
            'per_page' => $perPage,
            'category_id' => $categoryId,
        ])))->json();
    }

    /**
     * @return list<array{id: int, parent_id: int|null, name: string, name_bn: string|null}>
     */
    public function categories(): array
    {
        return $this->send(fn (PendingRequest $http) => $http->get('/api/eshop/categories'))->json('data');
    }

    /**
     * Fresh data of the given shop products. Products gone from the shop are not returned.
     *
     * @param  list<int>  $shopProductIds
     * @return array<int, array<string, mixed>> keyed by shop product id
     */
    public function lookup(array $shopProductIds): array
    {
        if ($shopProductIds === []) {
            return [];
        }

        $rows = [];

        foreach (array_chunk(array_values(array_unique($shopProductIds)), 200) as $chunk) {
            $data = $this->send(fn (PendingRequest $http) => $http->get('/api/eshop/products/lookup', ['ids' => implode(',', $chunk)]))->json('data');

            foreach ($data as $row) {
                $rows[(int) $row['id']] = $row;
            }
        }

        return $rows;
    }

    /**
     * Send a delivered order to the shop as a sale. Safe to call again: the shop saves it once.
     *
     * @return array{sale_id: int, invoice_no: string, total: float}
     */
    public function createSale(Order $order): array
    {
        $order->loadMissing('items');

        return $this->send(fn (PendingRequest $http) => $http->post('/api/eshop/sales', [
            'order_no' => $order->order_no,
            'customer' => [
                'name' => $order->customer_name,
                'phone' => $order->phone,
                'address' => $order->address,
            ],
            'items' => $order->items->map(fn ($item) => [
                'product_id' => $item->shop_product_id,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->all(),
            'delivery_charge' => (float) $order->delivery_charge,
            'discount' => (float) $order->discount,
            'payment_method' => $order->payment_method->shopKey(),
            'transaction_ref' => $order->transaction_ref,
            'note' => trim(($order->isPickup() ? 'Pickup' : 'Home delivery').($order->discount_note ? ' · '.$order->discount_note : '')),
        ]))->json();
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(callable $call): Response
    {
        if (! $this->isConfigured()) {
            throw new ShopApiException(__('The link to the shop software is not set up (SHOP_API_URL / SHOP_API_TOKEN in .env).'));
        }

        $http = Http::baseUrl((string) config('shop.api_url'))
            ->withToken((string) config('shop.api_token'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(20);

        try {
            $response = $call($http);
        } catch (ConnectionException) {
            throw new ShopApiException(__('Could not reach the shop software. Is it running and online?'));
        }

        if ($response->status() === 401) {
            throw new ShopApiException(__('The shop software did not accept the API token. Check SHOP_API_TOKEN.'));
        }

        if ($response->failed()) {
            $message = $response->json('message') ?: 'HTTP '.$response->status();
            throw new ShopApiException(__('Shop software error: :message', ['message' => $message]));
        }

        return $response;
    }
}
