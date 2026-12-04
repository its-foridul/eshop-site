<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\StaffIndex;
use App\Models\Order;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        app(Settings::class)->save(['default_locale' => 'en']);
        Http::fake(['shop.test/*' => Http::response(['shop_name' => 'Shop', 'branch' => ['id' => 1, 'name' => 'Main']])]);
    }

    private function order(): Order
    {
        return Order::query()->create([
            'order_no' => 'WEB-000001', 'status' => OrderStatus::Pending, 'customer_name' => 'Rahim', 'phone' => '01711000000',
            'delivery_method' => 'pickup', 'payment_method' => 'bkash', 'transaction_ref' => 'TRX12345',
            'subtotal' => 100, 'delivery_charge' => 0, 'total' => 100,
        ]);
    }

    /**
     * @param  array<string, int>  $expected  route path => status
     */
    private function assertPages(User $user, array $expected): void
    {
        $this->actingAs($user);

        foreach ($expected as $path => $status) {
            $this->get($path)->assertStatus($status);
        }
    }

    public function test_order_staff_only_reaches_orders(): void
    {
        $order = $this->order();
        $staff = User::factory()->staff(['orders'])->create();

        $this->assertPages($staff, [
            '/admin' => 200,
            '/admin/orders' => 200,
            '/admin/orders/'.$order->id => 200,
            '/admin/account' => 200,
            '/admin/products' => 403,
            '/admin/categories' => 403,
            '/admin/design' => 403,
            '/admin/settings' => 403,
            '/admin/staff' => 403,
        ]);

        // Menu shows only what they may use; no money on the dashboard.
        $this->get('/admin')
            ->assertSee('Orders')
            ->assertDontSee('Arrange website')
            ->assertDontSee('Staff &amp; access', false)
            ->assertDontSee('Delivered this month');
    }

    public function test_product_staff_reaches_products_categories_design_and_orders_only(): void
    {
        $staff = User::factory()->staff(['products', 'categories', 'design', 'orders'])->create();

        $this->assertPages($staff, [
            '/admin/products' => 200,
            '/admin/categories' => 200,
            '/admin/design' => 200,
            '/admin/orders' => 200,
            '/admin/settings' => 403,
            '/admin/staff' => 403,
        ]);
    }

    public function test_staff_with_orders_can_move_status_and_check_payment_and_it_is_logged(): void
    {
        $order = $this->order();
        $staff = User::factory()->staff(['orders'])->create(['name' => 'Karim']);
        $this->actingAs($staff);

        Livewire::test(OrderShow::class, ['order' => $order])->call('moveTo', 'confirmed')->assertHasNoErrors();
        Livewire::test(OrderShow::class, ['order' => $order->fresh()])->call('verifyPayment');

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNotNull($order->payment_verified_at);

        $this->assertSame(['payment_verified', 'confirmed'], $order->logs()->pluck('action')->all());
        $this->assertSame([$staff->id], $order->logs()->pluck('user_id')->unique()->values()->all());
        $this->get('/admin/orders/'.$order->id)->assertSee('Karim')->assertSee('History');
    }

    public function test_owner_creates_staff_with_ticked_areas_and_can_switch_them_off(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        Livewire::test(StaffIndex::class)
            ->call('create')
            ->set('name', 'Sumi')
            ->set('email', 'sumi@shop.local')
            ->set('password', 'secret123')
            ->call('usePreset', 'product_staff')
            ->call('save')
            ->assertHasNoErrors();

        $sumi = User::query()->where('email', 'sumi@shop.local')->sole();
        $this->assertFalse($sumi->isOwner());
        $this->assertEqualsCanonicalizing(['products', 'categories', 'design', 'marketing', 'orders'], $sumi->areas());
        $this->assertFalse($sumi->canUse('settings'));

        // Owner unticks "design" for her only.
        Livewire::test(StaffIndex::class)
            ->call('edit', $sumi->id)
            ->set('permissions', ['products', 'categories', 'orders'])
            ->call('save')
            ->assertHasNoErrors();
        $this->assertFalse($sumi->fresh()->canUse('design'));
        $this->assertTrue(Hash::check('secret123', $sumi->fresh()->password), 'Empty password keeps the old one.');

        // Switched off: cannot log in, and is thrown out if already logged in.
        Livewire::test(StaffIndex::class)->call('toggleActive', $sumi->id);
        $this->assertFalse($sumi->fresh()->is_active);

        auth()->logout();
        Livewire::test(Login::class)->set('email', 'sumi@shop.local')->set('password', 'secret123')->call('login')->assertHasErrors('email');
        $this->assertGuest();

        $this->actingAs($sumi->fresh())->get('/admin/products')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_staff_lands_on_their_own_page_after_login(): void
    {
        User::factory()->staff(['products'])->create(['email' => 'p@shop.local', 'password' => 'password']);

        Livewire::test(Login::class)->set('email', 'p@shop.local')->set('password', 'password')->call('login')
            ->assertRedirect(route('admin.products'));
    }

    public function test_owner_cannot_lock_themself_out(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        Livewire::test(StaffIndex::class)
            ->call('edit', $owner->id)
            ->set('role', 'staff')
            ->call('save')
            ->assertHasErrors('role');

        $this->assertTrue($owner->fresh()->isOwner());
    }

    public function test_staff_cannot_give_themself_more_access(): void
    {
        $staff = User::factory()->staff(['orders'])->create();
        $this->actingAs($staff);

        $this->get('/admin/staff')->assertForbidden();
        Livewire::test(StaffIndex::class)->assertForbidden();
    }
}
