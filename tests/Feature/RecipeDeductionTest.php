<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\RecipeItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class RecipeDeductionTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_order_deducts_and_cancel_restores_raw_ingredients(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('recipe_deduction_enabled', '1');

        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'unit' => 'kg',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $item = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        RecipeItem::query()->create([
            'menu_item_id' => $item->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 2,
        ]);

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'qty' => 3]],
        ])->assertRedirect();

        // 3 items * 2 = 6 deducted.
        $this->assertSame(94.0, (float) $ingredient->fresh()->quantity);

        $order = Order::sole();
        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame(100.0, (float) $ingredient->fresh()->quantity);
    }
}
