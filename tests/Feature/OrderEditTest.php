<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\OrderEditor;
use App\Livewire\Admin\OrderShow;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class OrderEditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $cable;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.api_url' => 'http://shop.test', 'shop.api_token' => 'secret']);
        Http::fake(['*' => Http::response([], 503)]);
        app(Settings::class)->save(['default_locale' => 'en', 'delivery_charge_inside' => 60, 'delivery_charge_outside' => 120, 'free_delivery_over' => 0]);
        $this->admin = User::factory()->create();
        $this->cable = Product::factory()->create(['shop_product_id' => 9, 'shop_name' => 'Cable', 'shop_price' => 150, 'stock' => 3]);
    }

    private function order(array $attributes = []): Order
    {
        $order = Order::query()->create(array_merge([
            'order_no' => 'WEB-000001', 'status' => OrderStatus::Pending, 'customer_name' => 'Rahim', 'phone' => '01711000000',
            'address' => 'Mirpur', 'delivery_method' => 'delivery', 'delivery_area' => 'inside', 'payment_method' => 'cod',
            'subtotal' => 300, 'delivery_charge' => 60, 'discount' => 0, 'total' => 360,
        ], $attributes));

        $order->items()->create(['product_id' => $this->cable->id, 'shop_product_id' => 9, 'name' => 'Cable', 'unit_price' => 150, 'quantity' => 2, 'line_total' => 300]);

        return $order;
    }

    public function test_staff_change_products_prices_and_customer_details_and_it_is_logged(): void
    {
        $charger = Product::factory()->create(['shop_product_id' => 12, 'shop_name' => 'Charger', 'shop_price' => 500, 'stock' => 5]);
        $order = $this->order();
        $this->actingAs($this->admin);

        Livewire::test(OrderEditor::class, ['order' => $order])
            ->set('lines.0.quantity', 1)
            ->set('lines.0.unit_price', '140')
            ->call('addProduct', $charger->id)
            ->set('address', 'Badda, Dhaka')
            ->set('deliveryArea', 'outside')
            ->assertSet('deliveryCharge', '120')
            ->set('discount', '40')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(640.0, (float) $order->subtotal);
        $this->assertSame(120.0, (float) $order->delivery_charge);
        $this->assertSame(720.0, (float) $order->total);
        $this->assertSame('Badda, Dhaka', $order->address);
        $this->assertSame('outside', $order->delivery_area);
        $this->assertSame([[9, 1, 140.0], [12, 1, 500.0]], $order->items()->orderBy('id')->get()
            ->map(fn ($item) => [(int) $item->shop_product_id, $item->quantity, (float) $item->unit_price])->all());

        $notes = $order->logs()->where('action', 'edited')->pluck('note');
        $this->assertTrue($notes->contains('Added Charger × 1'));
        $this->assertTrue($notes->contains('Cable: quantity 2 → 1'));
        $this->assertTrue($notes->contains(fn ($note) => str_starts_with($note, 'Address: Mirpur → Badda, Dhaka')));
        $this->assertTrue($notes->contains(fn ($note) => str_starts_with($note, 'Total:')));
    }

    public function test_more_pieces_than_the_shop_has_are_refused_but_fewer_are_fine(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin);

        Livewire::test(OrderEditor::class, ['order' => $order])
            ->set('lines.0.quantity', 4)
            ->call('save')
            ->assertHasErrors('lines');

        $this->assertSame(2, $order->items()->first()->quantity);

        // Stock ran out in the shop after the order; staff can still lower the quantity or change the address.
        $this->cable->update(['stock' => 0]);

        Livewire::test(OrderEditor::class, ['order' => $order->fresh()])
            ->set('lines.0.quantity', 1)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, $order->items()->first()->quantity);
    }

    public function test_an_order_needs_a_product_and_a_valid_phone(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin);

        Livewire::test(OrderEditor::class, ['order' => $order])
            ->call('removeLine', 0)
            ->set('phone', '12345')
            ->call('save')
            ->assertHasErrors(['lines', 'phone']);

        $this->assertSame(1, $order->items()->count());
    }

    public function test_packed_or_couriered_orders_cannot_be_changed(): void
    {
        $this->actingAs($this->admin);
        $packed = $this->order(['status' => OrderStatus::Packed]);

        Livewire::test(OrderShow::class, ['order' => $packed])
            ->assertDontSee('Edit order')
            ->call('startEditing')
            ->assertSet('editing', false);

        Livewire::test(OrderEditor::class, ['order' => $packed])
            ->set('lines.0.quantity', 1)
            ->call('save')
            ->assertHasErrors('edit');

        $this->assertSame(2, $packed->items()->first()->quantity);
        $this->assertFalse($this->order(['order_no' => 'WEB-000002', 'status' => OrderStatus::Confirmed, 'courier_consignment_id' => '555'])->canBeEdited());
    }
}
