<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\OrderIndex;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\Reports;
use App\Livewire\Admin\SiteSettings;
use App\Livewire\Store\TrackOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Steadfast courier, invoice and label printing, the sales report and the installable app.
 */
class CourierReportsAppTest extends TestCase
{
    use RefreshDatabase;

    private string $courierStatus = 'pending';

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en']);
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/create_order')) {
                return $request['recipient_phone'] === '01900000000'
                    ? Http::response(['status' => 400, 'errors' => ['recipient_address' => ['The recipient address field is required.']]], 422)
                    : Http::response(['status' => 200, 'message' => 'Consignment has been created successfully.', 'consignment' => [
                        'consignment_id' => 1424107, 'invoice' => $request['invoice'], 'tracking_code' => '15BAEB8A', 'status' => 'in_review',
                    ]]);
            }

            if (str_contains($request->url(), '/status_by_cid/')) {
                return Http::response(['status' => 200, 'delivery_status' => $this->courierStatus]);
            }

            if (str_contains($request->url(), '/get_balance')) {
                return Http::response(['status' => 200, 'current_balance' => 1250]);
            }

            if (str_contains($request->url(), '/api/eshop/sales')) {
                return Http::response(['sale_id' => 1, 'invoice_no' => 'B1-INV-000001', 'total' => 0], 201);
            }

            return Http::response(['message' => 'down'], 500);
        });
    }

    private function connectSteadfast(): void
    {
        app(Settings::class)->save(['steadfast_api_key' => 'api-123', 'steadfast_secret_key' => 'secret-456']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function order(array $attributes = []): Order
    {
        static $number = 0;
        $number++;
        $product = Product::factory()->create();

        $order = Order::query()->create(array_merge([
            'order_no' => 'WEB-00000'.$number, 'status' => OrderStatus::Confirmed, 'customer_name' => 'Rahim', 'phone' => '01711000000',
            'address' => 'House 5, Mirpur 10', 'delivery_method' => 'delivery', 'delivery_area' => 'inside', 'payment_method' => 'cod',
            'subtotal' => 300, 'delivery_charge' => 60, 'total' => 360,
        ], $attributes));
        $order->items()->create(['product_id' => $product->id, 'shop_product_id' => $product->shop_product_id, 'name' => 'Fast Charger', 'unit_price' => 150, 'quantity' => 2, 'line_total' => 300]);

        return $order;
    }

    public function test_order_is_sent_to_steadfast_and_becomes_given_to_courier(): void
    {
        $this->connectSteadfast();
        $order = $this->order();
        $this->actingAs(User::factory()->create());

        Livewire::test(OrderShow::class, ['order' => $order])
            ->assertSee('Send to Steadfast')
            ->call('sendToCourier')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertSame(['steadfast', '1424107', '15BAEB8A', 'in_review'], [$order->courier, $order->courier_consignment_id, $order->courier_tracking_code, $order->courier_status]);
        $this->assertSame(360.0, (float) $order->courier_cod_amount);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://portal.packzy.com/api/v1/create_order'
            && $request->hasHeader('Api-Key', 'api-123') && $request->hasHeader('Secret-Key', 'secret-456')
            && $request['invoice'] === $order->order_no && (float) $request['cod_amount'] === 360.0 && $request['recipient_phone'] === '01711000000');

        Livewire::test(TrackOrder::class)->set('orderNo', $order->order_no)->set('phone', '01711000000')->call('find')->assertSee('15BAEB8A');
    }

    public function test_prepaid_order_asks_courier_to_collect_nothing(): void
    {
        $this->connectSteadfast();
        $order = $this->order(['payment_method' => 'bkash', 'transaction_ref' => 'TRX1', 'payment_verified_at' => now(), 'status' => OrderStatus::Packed]);
        $this->actingAs(User::factory()->create());

        Livewire::test(OrderShow::class, ['order' => $order])->call('sendToCourier')->assertHasNoErrors();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/create_order') && (float) $request['cod_amount'] === 0.0);
        $this->assertSame(0.0, (float) $order->fresh()->courier_cod_amount);
    }

    public function test_steadfast_error_is_shown_and_order_stays_as_it_was(): void
    {
        $this->connectSteadfast();
        $order = $this->order(['phone' => '01900000000']);
        $this->actingAs(User::factory()->create());

        Livewire::test(OrderShow::class, ['order' => $order])->call('sendToCourier')->assertHasErrors('courier');

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNull($order->courier_consignment_id);
        $this->assertStringContainsString('recipient address field is required', $order->courier_error);
    }

    public function test_pending_or_pickup_orders_cannot_be_sent_and_steadfast_needs_keys(): void
    {
        $this->actingAs(User::factory()->create());
        $order = $this->order();

        Livewire::test(OrderShow::class, ['order' => $order])->assertSee('Set up Steadfast')->call('sendToCourier')->assertHasErrors('courier');

        $this->connectSteadfast();
        Livewire::test(OrderShow::class, ['order' => $this->order(['status' => OrderStatus::Pending])])->call('sendToCourier')->assertHasErrors('courier');
        Livewire::test(OrderShow::class, ['order' => $this->order(['delivery_method' => 'pickup', 'delivery_area' => null])])->assertDontSee('Send to Steadfast');
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/create_order'));
    }

    public function test_courier_sync_marks_delivered_parcels_and_saves_the_sale_in_the_shop(): void
    {
        $this->connectSteadfast();
        $order = $this->order(['status' => OrderStatus::Shipped, 'courier' => 'steadfast', 'courier_consignment_id' => '99', 'courier_status' => 'in_review']);

        $this->artisan('courier:sync')->assertSuccessful();
        $this->assertSame(['pending', OrderStatus::Shipped], [$order->fresh()->courier_status, $order->fresh()->status]);

        $this->courierStatus = 'delivered';
        $this->artisan('courier:sync')->assertSuccessful();

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame('B1-INV-000001', $order->shop_invoice_no);
        $this->assertTrue($order->logs()->where('action', 'courier_status')->exists());
    }

    public function test_delivered_parcel_waits_for_staff_when_auto_deliver_is_off(): void
    {
        $this->connectSteadfast();
        app(Settings::class)->save(['courier_auto_deliver' => false]);
        $this->courierStatus = 'delivered';
        $order = $this->order(['status' => OrderStatus::Shipped, 'courier' => 'steadfast', 'courier_consignment_id' => '99']);

        $this->artisan('courier:sync')->assertSuccessful();

        $this->assertSame(['delivered', OrderStatus::Shipped], [$order->fresh()->courier_status, $order->fresh()->status]);
    }

    public function test_all_packed_orders_are_sent_to_steadfast_at_once(): void
    {
        $this->connectSteadfast();
        $this->actingAs(User::factory()->create());
        $first = $this->order(['status' => OrderStatus::Packed]);
        $second = $this->order(['status' => OrderStatus::Packed]);
        $notPacked = $this->order();

        Livewire::test(OrderIndex::class)->assertSee('Send packed to Steadfast (2)')->call('sendPackedToCourier');

        $this->assertSame(OrderStatus::Shipped, $first->fresh()->status);
        $this->assertSame(OrderStatus::Shipped, $second->fresh()->status);
        $this->assertSame(OrderStatus::Confirmed, $notPacked->fresh()->status);
    }

    public function test_owner_saves_steadfast_keys_and_tests_the_connection(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteSettings::class)
            ->set('courier.api_key', ' api-123 ')
            ->set('courier.secret_key', 'secret-456')
            ->call('saveCourier')
            ->assertHasNoErrors();

        $this->assertSame('api-123', app(Settings::class)->get('steadfast_api_key'));

        Livewire::test(SiteSettings::class)->call('testCourier')->assertSee('Connected to Steadfast. Balance: ৳1,250');
    }

    public function test_invoice_and_parcel_labels_print(): void
    {
        $order = $this->order(['courier_tracking_code' => '15BAEB8A']);
        $packed = $this->order(['status' => OrderStatus::Packed, 'customer_name' => 'Karim Packed']);
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.orders.invoice', $order))->assertOk()
            ->assertSee($order->order_no)->assertSee('Fast Charger')->assertSee('৳360')->assertSee('Due');

        $this->get(route('admin.orders.labels', ['ids' => $order->id]))->assertOk()
            ->assertSee('House 5, Mirpur 10')->assertSee('15BAEB8A')->assertSee('Collect (COD)')->assertDontSee('Karim Packed');

        $this->get(route('admin.orders.labels'))->assertOk()->assertSee('Karim Packed')->assertDontSee($order->order_no);

        $this->actingAs(User::factory()->staff(['products'])->create());
        $this->get(route('admin.orders.invoice', $order))->assertForbidden();
    }

    public function test_sales_report_adds_up_delivered_orders_in_the_period(): void
    {
        $this->order(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(2), 'discount' => 20, 'total' => 340]);
        $this->order(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(1), 'payment_method' => 'bkash']);
        $this->order(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(45)]);
        $this->order(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()->subDay()]);
        $this->actingAs(User::factory()->create());

        Livewire::test(Reports::class)
            ->assertViewHas('summary', fn (array $summary) => $summary['sales'] === 700.0
                && $summary['delivery_charges'] === 120.0
                && $summary['product_sales'] === 580.0
                && $summary['discounts'] === 20.0
                && $summary['delivered'] === 2
                && $summary['cancelled'] === 1
                && $summary['cancel_rate'] === 33)
            ->assertSee('Fast Charger')
            ->set('period', 'year')
            ->assertViewHas('chart', fn (array $chart) => $chart['by'] === 'month');

        Livewire::test(Reports::class)->set('period', 'custom')->set('from', now()->subDays(50)->toDateString())->set('to', now()->subDays(40)->toDateString())
            ->assertViewHas('summary', fn (array $summary) => $summary['delivered'] === 1);

        $this->actingAs(User::factory()->staff(['orders'])->create());
        $this->get(route('admin.reports'))->assertForbidden();
    }

    public function test_shop_can_be_installed_as_an_app(): void
    {
        app(Settings::class)->save(['site_name' => 'Ostad Enterprise']);

        $this->get('/')->assertSee('rel="manifest"', false)->assertSee('data-install-app', false);
        $this->get(route('pwa.manifest'))->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('name', 'Ostad Enterprise')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('icons.2.purpose', 'maskable');
        $this->get(route('pwa.offline'))->assertOk()->assertSee('No internet');
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
    }
}
