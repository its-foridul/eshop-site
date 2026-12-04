<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\ProductEdit;
use App\Livewire\Admin\ProductIndex;
use App\Livewire\Admin\SiteSettings;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en']);
        $this->admin = User::factory()->create(['email' => 'admin@shop.local', 'password' => 'password']);
    }

    /**
     * @return array<string, mixed>
     */
    private function shopRow(int $id, string $name, float $price = 150, float $stock = 10): array
    {
        return [
            'id' => $id, 'sku' => "P{$id}", 'name' => $name, 'name_bn' => null,
            'category' => ['id' => 3, 'name' => 'Cables', 'name_bn' => 'ক্যাবল'], 'brand' => 'Baseus',
            'compatible_models' => null, 'description' => null, 'warranty_days' => 30, 'unit' => 'Piece',
            'price' => $price, 'stock' => $stock, 'image_url' => null,
        ];
    }

    private function order(array $attributes = []): Order
    {
        $product = Product::factory()->create(['shop_product_id' => 9]);

        $order = Order::query()->create(array_merge([
            'order_no' => 'WEB-000001', 'status' => OrderStatus::Pending, 'customer_name' => 'Rahim', 'phone' => '01711000000',
            'address' => 'Mirpur', 'delivery_method' => 'delivery', 'delivery_area' => 'inside', 'payment_method' => 'cod',
            'subtotal' => 300, 'delivery_charge' => 60, 'total' => 360,
        ], $attributes));

        $order->items()->create(['product_id' => $product->id, 'shop_product_id' => 9, 'name' => 'Cable', 'unit_price' => 150, 'quantity' => 2, 'line_total' => 300]);

        return $order;
    }

    public function test_admin_pages_need_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/products')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_log_in(): void
    {
        Livewire::test(Login::class)
            ->set('email', 'admin@shop.local')
            ->set('password', 'wrong')
            ->call('login')
            ->assertHasErrors('email');

        Livewire::test(Login::class)
            ->set('email', 'admin@shop.local')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_all_admin_pages_open(): void
    {
        Http::fake(['shop.test/*' => Http::response(['shop_name' => 'My Shop', 'branch' => ['id' => 1, 'name' => 'Main']])]);
        $order = $this->order();
        $product = Product::query()->first();

        $this->actingAs($this->admin);
        $this->get('/admin')->assertOk();
        $this->get('/admin/orders')->assertOk()->assertSee('WEB-000001');
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Rahim');
        $this->get('/admin/products')->assertOk();
        $this->get('/admin/products/'.$product->id.'/edit')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/categories')->assertOk();
    }

    public function test_picker_adds_only_ticked_shop_products(): void
    {
        Http::fake([
            'shop.test/api/eshop/products/lookup*' => Http::response(['data' => [$this->shopRow(1, 'Type-C Cable')]]),
            'shop.test/api/eshop/products*' => Http::response([
                'data' => [$this->shopRow(1, 'Type-C Cable'), $this->shopRow(2, 'Phone Holder')],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 2],
            ]),
        ]);

        $this->actingAs($this->admin);
        $cables = Category::factory()->create(['name' => 'Cables']);

        $picker = Livewire::test(ProductIndex::class)
            ->call('openPicker')
            ->assertSee('Type-C Cable')
            ->assertSee('Phone Holder')
            ->set('selected', ['1'])
            ->call('addSelected')
            ->assertHasErrors('addCategoryId');

        $this->assertSame(0, Product::query()->count(), 'A website category must be chosen first.');

        $picker->set('addCategoryId', $cables->id)->call('addSelected')->assertHasNoErrors();

        $product = Product::query()->sole();
        $this->assertSame($cables->id, $product->site_category_id);
        $this->assertSame(1, (int) $product->shop_product_id);
        $this->assertSame('Type-C Cable', $product->shop_name);
        $this->assertSame('Cables', $product->category_name);
        $this->assertSame('150.00', $product->shop_price);

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer secret'));
    }

    public function test_picker_shows_a_clear_message_when_shop_is_offline(): void
    {
        Http::fake(fn () => throw new ConnectionException('refused'));

        $this->actingAs($this->admin);

        Livewire::test(ProductIndex::class)
            ->call('openPicker')
            ->assertSee('Could not reach the shop software');
    }

    public function test_sync_hides_products_removed_in_the_shop(): void
    {
        $kept = Product::factory()->create(['shop_product_id' => 1, 'stock' => 10]);
        $gone = Product::factory()->create(['shop_product_id' => 2]);

        Http::fake(['shop.test/*' => Http::response(['data' => [$this->shopRow(1, 'Cable', 175, 4)]])]);

        $this->artisan('shop:sync')->assertSuccessful();

        $this->assertSame('175.00', $kept->fresh()->shop_price);
        $this->assertSame('4.000', $kept->fresh()->stock);
        $this->assertFalse($gone->fresh()->in_shop);
    }

    public function test_product_edit_saves_website_text_price_and_photos(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['shop_name' => 'CBL-TC 1M']);
        $category = Category::factory()->create();
        $this->actingAs($this->admin);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->call('save')
            ->assertHasErrors('site_category_id');

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->set('photos', [UploadedFile::fake()->image('a.jpg', 2000, 1500), UploadedFile::fake()->image('b.png', 400, 400)])
            ->set('site_category_id', $category->id)
            ->set('name', 'Fast Type-C Cable 1m')
            ->set('name_bn', 'ফাস্ট টাইপ-সি ক্যাবল')
            ->set('online_price', '135')
            ->set('is_featured', true)
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh()->load('images');
        $this->assertSame('Fast Type-C Cable 1m', $product->name);
        $this->assertSame('135.00', $product->online_price);
        $this->assertTrue($product->is_featured);
        $this->assertStringStartsWith('fast-type-c-cable-1m', $product->slug);
        $this->assertCount(2, $product->images);
        Storage::disk('public')->assertExists($product->images->first()->path);

        [$width] = getimagesizefromstring(Storage::disk('public')->get($product->images->first()->path));
        $this->assertSame(1200, $width, 'Big photos are made smaller.');
    }

    public function test_order_moves_through_steps_and_delivered_goes_to_shop(): void
    {
        Http::fake(['shop.test/api/eshop/sales' => Http::response(['sale_id' => 5, 'invoice_no' => 'B1-INV-000005', 'total' => 360], 201)]);
        $order = $this->order();
        $this->actingAs($this->admin);

        foreach (['confirmed', 'packed', 'shipped', 'delivered'] as $step) {
            Livewire::test(OrderShow::class, ['order' => $order->fresh()])->call('moveTo', $step)->assertHasNoErrors();
        }

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame('B1-INV-000005', $order->shop_invoice_no);
        $this->assertNotNull($order->shop_synced_at);

        Http::assertSent(fn (Request $request) => $request->url() === 'http://shop.test/api/eshop/sales'
            && $request['order_no'] === 'WEB-000001'
            && $request['payment_method'] === 'cash'
            && $request['delivery_charge'] == 60
            && $request['items'][0]['product_id'] === 9
            && $request['items'][0]['quantity'] === 2);
    }

    public function test_order_cannot_skip_steps(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin);

        Livewire::test(OrderShow::class, ['order' => $order])->call('moveTo', 'delivered')->assertHasErrors('status');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_bkash_order_must_be_checked_before_delivery(): void
    {
        Http::fake(['shop.test/*' => Http::response(['sale_id' => 1, 'invoice_no' => 'INV-1', 'total' => 360], 201)]);
        $order = $this->order(['status' => OrderStatus::Shipped, 'payment_method' => 'bkash', 'transaction_ref' => 'ABC123XYZ']);
        $this->actingAs($this->admin);

        Livewire::test(OrderShow::class, ['order' => $order])->call('moveTo', 'delivered')->assertHasErrors('status');

        Livewire::test(OrderShow::class, ['order' => $order->fresh()])->call('verifyPayment');
        Livewire::test(OrderShow::class, ['order' => $order->fresh()])->call('moveTo', 'delivered')->assertHasNoErrors();

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        Http::assertSent(fn (Request $request) => $request['payment_method'] === 'bkash' && $request['transaction_ref'] === 'ABC123XYZ');
    }

    public function test_failed_send_to_shop_is_kept_and_can_be_retried(): void
    {
        Http::fakeSequence('shop.test/*')
            ->pushFailedConnection()
            ->push(['sale_id' => 7, 'invoice_no' => 'B1-INV-000007', 'total' => 360], 201);

        $order = $this->order(['status' => OrderStatus::Shipped]);
        $this->actingAs($this->admin);

        Livewire::test(OrderShow::class, ['order' => $order])->call('moveTo', 'delivered');

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNull($order->shop_synced_at);
        $this->assertNotNull($order->shop_sync_error);

        Livewire::test(OrderShow::class, ['order' => $order])->call('sendToShop')->assertSee('B1-INV-000007');
        $this->assertNull($order->fresh()->shop_sync_error);
    }

    public function test_cancel_asks_first_and_saves_reason(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin);

        Livewire::test(OrderShow::class, ['order' => $order])
            ->call('moveTo', 'cancelled')
            ->assertSet('confirmCancel', true)
            ->set('cancelReason', 'Customer did not answer')
            ->call('moveTo', 'cancelled');

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('Customer did not answer', $order->cancel_reason);
    }

    public function test_settings_are_saved_and_need_a_payment_method(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SiteSettings::class)
            ->set('form.site_name', 'Ostad Mobile')
            ->set('form.bkash_number', '01700000000')
            ->set('form.delivery_charge_inside', '70')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Ostad Mobile', app(Settings::class)->get('site_name'));
        $this->assertSame('70', app(Settings::class)->get('delivery_charge_inside'));

        Livewire::test(SiteSettings::class)
            ->set('form.cod_enabled', false)
            ->set('form.bkash_number', '')
            ->set('form.nagad_number', '')
            ->call('save')
            ->assertHasErrors('form.cod_enabled');
    }

    public function test_owner_chooses_the_logo_for_each_place_and_the_app_icon(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $this->get(route('admin.dashboard'))->assertSee('brand-mark', false);
        $this->get(route('pwa.manifest'))->assertJsonPath('icons.0.src', asset('icons/icon-192.png'));

        Livewire::test(SiteSettings::class)
            ->set('logo', UploadedFile::fake()->image('logo.png', 300, 120))
            ->set('form.login_logo', 'upload')
            ->set('form.admin_menu_logo', 'upload')
            ->set('appIcon', UploadedFile::fake()->image('icon.png', 800, 600))
            ->call('save')
            ->assertHasNoErrors();

        $settings = app(Settings::class);
        $logo = $settings->get('logo');
        [$iconWidth, $iconHeight] = getimagesizefromstring(Storage::disk('public')->get($settings->get('app_icon')));
        $this->assertSame([512, 512], [$iconWidth, $iconHeight], 'The app icon is cut square.');

        $this->get(route('admin.dashboard'))->assertSee('storage/'.$logo, false)->assertDontSee('brand-mark', false);
        $this->get(route('pwa.manifest'))->assertJsonPath('icons.0.src', asset('storage/'.$settings->get('app_icon_small')));

        Livewire::test(SiteSettings::class)->call('removeImage', 'app_icon');
        $this->assertNull(app(Settings::class)->get('app_icon'));

        auth()->logout();
        $this->get(route('admin.login'))->assertSee('storage/'.$logo, false);

        app(Settings::class)->save(['login_logo' => 'ostad']);
        $this->get(route('admin.login'))->assertDontSee('storage/'.$logo, false)->assertSee('ostad-logo', false);
    }
}
