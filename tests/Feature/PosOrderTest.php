<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RestaurantRole;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class PosOrderTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Restaurant, 2: MenuItem}
     */
    private function setupMenu(): array
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $category = $restaurant->menuCategories()->create(['name' => 'Mains']);
        $item = $restaurant->menuItems()->create([
            'category_id' => $category->id,
            'name' => 'Pizza',
            'price_paise' => 30000,
        ]);

        return [$user, $restaurant, $item];
    }

    public function test_pos_screen_renders(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.pos.index'))
            ->assertOk()
            ->assertSee('Pizza');
    }

    public function test_owner_can_create_dine_in_order_with_server_side_pricing(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $response = $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'dine_in',
            'table_number' => '12',
            'customer_name' => 'Asha',
            'discount_paise' => 5000,
            'items' => [
                ['menu_item_id' => $item->id, 'qty' => 2],
            ],
        ]);

        $order = Order::sole();
        $response->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('12', $order->table_number);
        $this->assertSame(60000, $order->subtotal_paise);
        $this->assertSame(5000, $order->discount_paise);
        $this->assertSame(55000, $order->total_paise);
        $this->assertSame('#00001', $order->code);

        $line = $order->items()->sole();
        $this->assertSame('Pizza', $line->name);
        $this->assertSame(30000, $line->unit_price_paise);
        $this->assertSame(60000, $line->line_total_paise);
        $this->assertSame($user->id, $order->created_by);
    }

    public function test_tax_is_calculated_exclusively(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $restaurant->update(['tax_mode' => 'exclusive']);
        $restaurant->setSetting('tax_rate', '10');

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ]);

        $order = Order::sole();
        $this->assertSame(30000, $order->subtotal_paise);
        $this->assertSame(3000, $order->tax_paise);
        $this->assertSame(33000, $order->total_paise);
    }

    public function test_five_percent_gst_snapshots_rate_and_splits_legs(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $restaurant->update(['tax_mode' => 'exclusive']);
        $restaurant->setSetting('tax_rate', '5');
        $restaurant->setSetting('tax_regime', 'gst_intra');

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'discount_paise' => 5000,
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ]);

        $order = Order::sole();
        // Subtotal 30000, discount 5000 -> taxable 25000
        // Tax (5%) = 1250, CGST/SGST = 625 each, total = 26250
        $this->assertSame(30000, $order->subtotal_paise);
        $this->assertSame(5000, $order->discount_paise);
        $this->assertSame(1250, $order->tax_paise);
        $this->assertSame(625, $order->cgst_paise);
        $this->assertSame(625, $order->sgst_paise);
        $this->assertSame(26250, $order->total_paise);
        $this->assertSame(5.0, $order->tax_rate);
    }

    public function test_tax_calculated_on_discounted_amount(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $restaurant->update(['tax_mode' => 'exclusive']);
        $restaurant->setSetting('tax_rate', '10');

        // Subtotal: 30000 (₹300), Discount: 5000 (₹50)
        // Taxable: 25000 (₹250)
        // Tax (10%): 2500 (₹25)
        // Total: 27500 (₹275)
        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'discount_paise' => 5000,
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ]);

        $order = Order::sole();
        $this->assertSame(30000, $order->subtotal_paise);
        $this->assertSame(5000, $order->discount_paise);
        $this->assertSame(2500, $order->tax_paise);
        $this->assertSame(27500, $order->total_paise);
    }

    public function test_dine_in_requires_table_number(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'dine_in',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ])->assertSessionHasErrors('table_number');

        $this->assertSame(0, Order::count());
    }

    public function test_sold_out_item_cannot_be_ordered(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $item->forceFill(['is_sold_out' => true])->save();

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, Order::count());
    }

    public function test_cashier_can_take_orders(): void
    {
        [$owner, $restaurant, $item] = $this->setupMenu();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.pos.index'))
            ->assertOk();

        $this->actingAsMember($cashier, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ])->assertRedirect();

        $this->assertSame(1, Order::count());
    }

    public function test_order_status_follows_valid_transitions_only(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ]);

        $order = Order::sole();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'completed'])
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'preparing'])
            ->assertSessionHas('status');
        $this->assertSame(OrderStatus::Preparing, $order->refresh()->status);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'ready'])
            ->assertSessionHas('status');

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'served'])
            ->assertSessionHas('status');

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'completed'])
            ->assertSessionHas('status');

        $this->assertSame(OrderStatus::Completed, $order->refresh()->status);
    }

    public function test_orders_list_and_show_render(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'delivery',
            'customer_name' => 'Ravi',
            'items' => [['menu_item_id' => $item->id, 'qty' => 3]],
        ]);

        $order = Order::sole();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->code);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Pizza')
            ->assertSee('Ravi');
    }

    public function test_discount_is_clamped_to_subtotal(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'discount_paise' => 999999,
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ]);

        $order = Order::sole();
        $this->assertSame(30000, $order->discount_paise);
        $this->assertSame(0, $order->total_paise);
    }
}
