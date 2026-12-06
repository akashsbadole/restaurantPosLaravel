<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class CustomerLoyaltyTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_owner_can_create_and_view_customer(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.customers.store'), [
                'name' => 'Asha',
                'phone' => '9990001111',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Asha',
            'phone' => '9990001111',
        ]);

        $customer = Customer::query()->firstOrFail();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Asha');
    }

    public function test_pos_order_links_customer_and_tracks_spend(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $item = $restaurant->menuItems()->create([
            'name' => 'Tea',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'customer_name' => 'Ravi',
            'customer_phone' => '8880002222',
            'items' => [['menu_item_id' => $item->id, 'qty' => 2]],
        ])->assertRedirect();

        $customer = Customer::query()->firstOrFail();
        $this->assertSame('Ravi', $customer->name);
        $this->assertSame(1, $customer->visits);
        $this->assertSame(20000, $customer->total_spent_paise);

        $order = Order::sole();
        $this->assertSame($customer->id, $order->customer_id);
    }

    public function test_completing_order_awards_loyalty_points(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('loyalty_points_per_100_paise', '1');
        $item = $restaurant->menuItems()->create([
            'name' => 'Thali',
            'price_paise' => 20000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'customer_name' => 'Meena',
            'customer_phone' => '7770003333',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ]);

        $order = Order::sole();

        foreach (['preparing', 'ready', 'served', 'completed'] as $status) {
            $this->actingAsMember($user, $restaurant)
                ->post(route('admin.orders.status', $order), ['status' => $status]);
        }

        $customer = Customer::query()->firstOrFail();
        // 20000 paise = 200 rupees => 2 points at 1 point per 100 rupees.
        $this->assertSame(2, $customer->loyalty_points);
        $this->assertDatabaseHas('loyalty_transactions', [
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'type' => 'earn',
        ]);
    }
}
