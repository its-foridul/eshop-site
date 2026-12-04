<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Printable pages: the customer invoice and the parcel labels to stick on boxes.
 */
class PrintController extends Controller
{
    public function invoice(Order $order): View
    {
        $order->load('items');

        return view('print.invoice', ['order' => $order, ...$this->shop()]);
    }

    /**
     * Labels for the orders given in ?ids=1,2,3, or for all packed home-delivery orders.
     */
    public function labels(Request $request): View
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($id) => (int) $id)->filter()->take(200);

        $orders = Order::query()
            ->with('items')
            ->where('delivery_method', 'delivery')
            ->when($ids->isNotEmpty(),
                fn ($query) => $query->whereKey($ids),
                fn ($query) => $query->where('status', OrderStatus::Packed))
            ->orderBy('id')
            ->get();

        return view('print.labels', ['orders' => $orders, ...$this->shop()]);
    }

    /**
     * Shop name and logo for the printed pages.
     *
     * @return array{siteName: string, logo: string|null, useOstadLogo: bool}
     */
    private function shop(): array
    {
        $logo = settings()->get('logo');

        return [
            'siteName' => (string) settings()->localized('site_name'),
            'logo' => $logo,
            'useOstadLogo' => settings()->get('header_logo') !== 'upload' || ! $logo,
        ];
    }
}
