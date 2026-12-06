<?php

namespace Tests\Feature;

use App\Models\ModifierGroup;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class ModifierTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_pos_order_applies_modifier_price_and_snapshots_it(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $group = ModifierGroup::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Size',
            'min_select' => 0,
            'max_select' => 1,
        ]);
        $large = $group->options()->create(['name' => 'Large', 'price_paise' => 2000]);

        $item = $restaurant->menuItems()->create([
            'name' => 'Coffee',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $item->modifierGroups()->attach($group->id);

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'items' => [
                ['menu_item_id' => $item->id, 'qty' => 2, 'modifiers' => [$large->id]],
            ],
        ])->assertRedirect();

        $order = Order::sole();
        // (10000 + 2000) * 2 = 24000
        $this->assertSame(24000, $order->subtotal_paise);
        $this->assertSame(24000, $order->total_paise);

        $line = $order->items()->sole();
        $this->assertSame(10000, $line->unit_price_paise);
        $this->assertSame(24000, $line->line_total_paise);
        $this->assertDatabaseHas('order_item_modifiers', [
            'order_item_id' => $line->id,
            'modifier_option_id' => $large->id,
            'name' => 'Large',
            'price_paise' => 2000,
        ]);
    }

    public function test_guest_order_applies_modifier_price(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();

        $group = ModifierGroup::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Add-ons',
            'min_select' => 0,
            'max_select' => 2,
        ]);
        $cheese = $group->options()->create(['name' => 'Cheese', 'price_paise' => 1500]);

        $item = $restaurant->menuItems()->create([
            'name' => 'Pizza',
            'price_paise' => 20000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $item->modifierGroups()->attach($group->id);

        $this->post(route('guest.order.store', ['restaurant' => $restaurant, 'table' => 'T1']), [
            'customer_name' => 'Ravi',
            'items' => [
                ['menu_item_id' => $item->id, 'qty' => 1, 'modifiers' => [$cheese->id]],
            ],
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(21500, $order->total_paise);
    }
}
