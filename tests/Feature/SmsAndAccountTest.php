<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\NewOrderAlert;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\SiteSettings;
use App\Livewire\Store\Account;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\ProductPage;
use App\Models\BlockedPhone;
use App\Models\Order;
use App\Models\Product;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\Cart;
use App\Services\FraudCheck;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * SMS messages, customer login with an SMS code, the fake-order check and the new order alert.
 */
class SmsAndAccountTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array<string, mixed>>|null */
    private ?array $shopRows = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en', 'delivery_charge_inside' => 60]);
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'sms.test')) {
                return Http::response('SMS SUBMITTED');
            }

            if (str_contains($request->url(), '/api/eshop/sales')) {
                return Http::response(['sale_id' => 1, 'invoice_no' => 'B1-INV-000001', 'total' => 0], 201);
            }

            return $this->shopRows === null
                ? Http::response(['message' => 'down'], 500)
                : Http::response(['data' => $this->shopRows]);
        });
    }

    private function turnOnSms(): void
    {
        app(Settings::class)->save([
            'sms_enabled' => true,
            'sms_api_url' => 'http://sms.test/send?to={phone}&msg={message}&key={api_key}',
            'sms_api_key' => 'k123',
            'sms_admin_numbers' => '01999000000',
            'sms_events' => 'order_placed,order_shipped,back_in_stock,admin_new_order',
        ]);
    }

    private function checkout(string $phone = '01711000000'): Testable
    {
        app(Cart::class)->add(Product::factory()->create(['shop_name' => 'Cable', 'shop_price' => 150]), 1);

        return Livewire::test(Checkout::class)
            ->set('customer_name', 'Rahim')
            ->set('phone', $phone)
            ->set('delivery_method', 'delivery')
            ->set('delivery_area', 'inside')
            ->set('address', 'Mirpur 10')
            ->set('payment_method', 'cod');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pastOrder(string $phone, OrderStatus $status, array $attributes = []): Order
    {
        static $number = 100;
        $number++;

        return Order::query()->create(array_merge([
            'order_no' => 'WEB-000'.$number, 'status' => $status, 'customer_name' => 'Karim', 'phone' => $phone,
            'address' => 'Uttara', 'delivery_method' => 'delivery', 'delivery_area' => 'inside', 'payment_method' => 'cod',
            'subtotal' => 100, 'delivery_charge' => 60, 'total' => 160,
        ], $attributes));
    }

    /**
     * The login code from the last SMS sent to the gateway.
     */
    private function lastSentCode(): string
    {
        $request = collect(Http::recorded())->map(fn (array $pair) => $pair[0])->last(fn (Request $request) => str_contains($request->url(), 'sms.test'));
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        preg_match('/[0-9]{6}/', $query['msg'], $match);

        return $match[0];
    }

    public function test_customer_and_owner_get_sms_for_a_new_order_and_its_steps(): void
    {
        $this->turnOnSms();
        $this->checkout()->call('placeOrder')->assertHasNoErrors();
        $order = Order::query()->sole();

        $this->assertSame(['order_placed', 'admin_new_order'], SmsLog::query()->orderBy('id')->pluck('event')->all());
        $this->assertSame('sent', SmsLog::query()->where('event', 'order_placed')->value('status'));
        $this->assertStringContainsString($order->order_no, SmsLog::query()->where('event', 'order_placed')->value('message'));
        $this->assertSame('01999000000', SmsLog::query()->where('event', 'admin_new_order')->value('phone'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'to=8801711000000') && str_contains($request->url(), 'key=k123'));

        $this->actingAs(User::factory()->create());
        Livewire::test(OrderShow::class, ['order' => $order])->call('moveTo', 'confirmed');
        $this->assertSame(2, SmsLog::query()->count(), 'Confirmed SMS is switched off.');

        Livewire::test(OrderShow::class, ['order' => $order->fresh()])->call('moveTo', 'packed')->call('moveTo', 'shipped');
        $this->assertSame('order_shipped', SmsLog::query()->latest('id')->value('event'));
    }

    public function test_no_sms_is_sent_while_sms_is_off(): void
    {
        $this->checkout()->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(0, SmsLog::query()->count());
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'sms.test'));
    }

    public function test_owner_saves_sms_settings_and_sends_a_test_sms(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteSettings::class)
            ->set('sms.enabled', true)
            ->set('sms.api_url', 'http://sms.test/send?to={phone}')
            ->call('saveSms')
            ->assertHasErrors('sms.api_url');

        Livewire::test(SiteSettings::class)
            ->set('sms.enabled', true)
            ->set('sms.api_url', 'http://sms.test/send?to={phone}&msg={message}')
            ->set('sms.events', ['order_placed'])
            ->call('saveSms')
            ->assertHasNoErrors();

        $settings = app(Settings::class);
        $this->assertTrue($settings->bool('sms_enabled'));
        $this->assertSame('order_placed', $settings->get('sms_events'));
        $this->assertNull($settings->get('sms_tpl_order_placed'), 'Unchanged texts are not saved.');

        Livewire::test(SiteSettings::class)
            ->set('testPhone', '+880 1811-000000')
            ->call('sendTestSms')
            ->assertSet('testPhone', '01811000000')
            ->assertSee('Sent! Check the phone.');
    }

    public function test_customer_logs_in_with_an_sms_code_and_orders_again(): void
    {
        $this->turnOnSms();
        $product = Product::factory()->create(['shop_name' => 'Earbuds', 'stock' => 5]);
        $order = $this->pastOrder('01711000000', OrderStatus::Delivered, ['customer_name' => 'Rahim', 'address' => 'Mirpur 10']);
        $order->items()->create(['product_id' => $product->id, 'shop_product_id' => $product->shop_product_id, 'name' => 'Earbuds', 'unit_price' => 100, 'quantity' => 2, 'line_total' => 200]);
        $this->pastOrder('01822000000', OrderStatus::Delivered);

        $page = Livewire::test(Account::class)
            ->set('phone', '01711-000000')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('codeSent', true);

        $code = $this->lastSentCode();
        $this->assertSame('otp', SmsLog::query()->latest('id')->value('event'));

        $page->set('code', $code === '111111' ? '222222' : '111111')->call('verify')->assertHasErrors('code');
        $page->set('code', $code)->call('verify')->assertHasNoErrors()
            ->assertSee($order->order_no)
            ->assertDontSee('WEB-000'.($order->id + 1));

        $page->call('reorder', $order->id)->assertRedirect(route('cart'));
        $this->assertSame([$product->id => 2], app(Cart::class)->raw());

        Livewire::test(Checkout::class)->assertSet('phone', '01711000000')->assertSet('customer_name', 'Rahim')->assertSet('address', 'Mirpur 10');
    }

    public function test_login_code_expires_and_cannot_be_asked_again_at_once(): void
    {
        $this->turnOnSms();
        $page = Livewire::test(Account::class)->set('phone', '01711000000')->call('sendCode');
        $code = $this->lastSentCode();

        $page->call('sendCode')->assertHasErrors('phone');

        $this->travel(6)->minutes();
        $page->set('code', $code)->call('verify')->assertHasErrors('code')->assertDontSee('My orders');
    }

    public function test_account_login_is_closed_without_sms_but_guests_can_still_order(): void
    {
        $this->get(route('account'))->assertOk()->assertSee('Account login is not open yet.');
        $this->checkout()->call('placeOrder')->assertHasNoErrors();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_risky_and_blocked_numbers_are_flagged(): void
    {
        $fraud = app(FraudCheck::class);
        $this->pastOrder('01711000000', OrderStatus::Delivered);
        $this->pastOrder('01711000000', OrderStatus::Delivered);
        $this->pastOrder('01811000000', OrderStatus::Cancelled);
        $this->pastOrder('01811000000', OrderStatus::Cancelled);
        $current = $this->pastOrder('01811000000', OrderStatus::Pending);

        $this->assertSame('good', $fraud->forPhone('01711000000')['level']);
        $this->assertSame('new', $fraud->forPhone('01911000000')['level']);
        $risky = $fraud->forPhone('01811000000', $current->id);
        $this->assertSame(['warn', 0, 2], [$risky['level'], $risky['success_rate'], $risky['cancelled']]);
        $this->assertSame(['01711000000' => 'good', '01811000000' => 'warn'], $fraud->levels(['01711000000', '01811000000']));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.orders'))->assertSee('Risky');
        Livewire::test(OrderShow::class, ['order' => $current])->assertSee('Careful: many past orders were not received')->call('toggleBlock');
        $this->assertTrue(BlockedPhone::isBlocked('01811000000'));

        $this->checkout('01811000000')->call('placeOrder')->assertHasErrors('phone');
        $this->assertSame(5, Order::query()->count());

        Livewire::test(OrderShow::class, ['order' => $current])->call('toggleBlock');
        $this->assertFalse(BlockedPhone::isBlocked('01811000000'));
    }

    public function test_back_in_stock_request_gets_an_sms(): void
    {
        $this->turnOnSms();
        $product = Product::factory()->create(['shop_product_id' => 77, 'stock' => 0]);
        Livewire::test(ProductPage::class, ['product' => $product])->set('alertPhone', '01811000000')->call('requestStockAlert');

        $this->shopRows = [['id' => 77, 'sku' => 'P77', 'name' => 'Cable', 'category' => null, 'brand' => null, 'compatible_models' => null, 'warranty_days' => null, 'unit' => 'Piece', 'price' => 150, 'stock' => 5, 'image_url' => null]];
        $this->artisan('shop:sync')->assertSuccessful();

        $log = SmsLog::query()->sole();
        $this->assertSame(['back_in_stock', '01811000000'], [$log->event, $log->phone]);
    }

    public function test_admin_panel_is_told_about_new_orders(): void
    {
        $this->actingAs(User::factory()->create());
        $alert = Livewire::test(NewOrderAlert::class);

        $alert->call('check')->assertNotDispatched('new-order');

        $order = $this->pastOrder('01711000000', OrderStatus::Pending);
        $alert->call('check')->assertDispatched('new-order', title: 'New order '.$order->order_no);

        $this->actingAs(User::factory()->staff(['products'])->create());
        $this->pastOrder('01711000000', OrderStatus::Pending);
        Livewire::test(NewOrderAlert::class)->call('check')->assertNotDispatched('new-order');
    }
}
