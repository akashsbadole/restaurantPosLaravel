<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class OnlineOrderTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_delivery_order_includes_fee_and_is_trackable(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('online_ordering_enabled', '1');
        $restaurant->setSetting('delivery_fee_paise', '5000');

        $category = $restaurant->menuCategories()->create(['name' => 'Mains', 'is_active' => true]);
        $item = $restaurant->menuItems()->create([
            'category_id' => $category->id,
            'name' => 'Burger',
            'price_paise' => 20000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->get(route('online.order', $restaurant))->assertOk()->assertSee('Burger');

        $this->post(route('online.order.store', $restaurant), [
            'customer_name' => 'Ravi',
            'customer_phone' => '8880002222',
            'type' => 'delivery',
            'address' => '12 Main St',
            'items' => json_encode([
                ['menu_item_id' => $item->id, 'qty' => 1],
            ]),
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame('delivery', $order->type->value);
        // 20000 + 5000 delivery fee = 25000
        $this->assertSame(25000, $order->total_paise);

        $this->get(route('online.track', ['restaurant' => $restaurant, 'code' => $order->code, 'phone' => '8880002222']))
            ->assertOk()
            ->assertSee($order->code);
    }

    public function test_online_ordering_disabled_returns_404(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();

        $this->get(route('online.order', $restaurant))->assertNotFound();
    }
}
