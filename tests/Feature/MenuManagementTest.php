<?php

namespace Tests\Feature;

use App\Enums\RestaurantRole;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_owner_can_create_category_and_item(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.menu.categories.store'), ['name' => 'Starters'])
            ->assertRedirect();

        $category = MenuCategory::sole();
        $this->assertSame('Starters', $category->name);
        $this->assertSame($restaurant->id, $category->restaurant_id);

        $this->actingAsMember($user, $restaurant)->post(route('admin.menu.items.store'), [
            'name' => 'Spring Rolls',
            'description' => 'Crispy veg rolls',
            'price_paise' => 12500,
            'category_id' => $category->id,
        ])->assertRedirect();

        $item = MenuItem::sole();
        $this->assertSame(12500, $item->price_paise);
        $this->assertSame($category->id, $item->category_id);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.menu.index'))
            ->assertOk()
            ->assertSee('Spring Rolls')
            ->assertSee('Starters');
    }

    public function test_cashier_cannot_mutate_menu(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.menu.categories.store'), ['name' => 'Hack'])
            ->assertForbidden();

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.menu.index'))
            ->assertOk()
            ->assertDontSee('Add menu item');
    }

    public function test_item_can_be_updated_toggled_and_deleted(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $category = $restaurant->menuCategories()->create(['name' => 'Mains']);
        $item = $restaurant->menuItems()->create([
            'category_id' => $category->id,
            'name' => 'Burger',
            'price_paise' => 20000,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->put(route('admin.menu.items.update', $item), [
                'name' => 'Cheese Burger',
                'price_paise' => 25000,
                'category_id' => $category->id,
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('Cheese Burger', $item->name);
        $this->assertSame(25000, $item->price_paise);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.menu.items.toggle', [$item, 'is_sold_out']))
            ->assertRedirect();

        $this->assertTrue($item->refresh()->is_sold_out);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.menu.items.toggle', [$item, 'is_available']))
            ->assertRedirect();

        $this->assertFalse($item->refresh()->is_available);

        $this->actingAsMember($user, $restaurant)
            ->delete(route('admin.menu.items.destroy', $item))
            ->assertRedirect();

        $this->assertDatabaseMissing('menu_items', ['id' => $item->id]);
    }

    public function test_category_delete_keeps_items_uncategorized(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $category = $restaurant->menuCategories()->create(['name' => 'Old']);
        $restaurant->menuItems()->create(['category_id' => $category->id, 'name' => 'Kept', 'price_paise' => 100]);

        $this->actingAsMember($user, $restaurant)
            ->delete(route('admin.menu.categories.destroy', $category))
            ->assertRedirect();

        $this->assertNull(MenuItem::sole()->category_id);
    }

    public function test_menu_item_plan_limit_blocks_when_reached(): void
    {
        $this->seedPlans();
        config(['billing.single_store' => false]);

        $free = Plan::where('code', Plan::FREE)->firstOrFail();
        $free->forceFill(['limits' => ['branches' => 1, 'members' => 3, 'menu_items' => 1]])->save();

        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->menuItems()->create(['name' => 'Only one', 'price_paise' => 100]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.menu.items.store'), [
                'name' => 'Second item',
                'price_paise' => 200,
            ])
            ->assertRedirect(route('billing.plans'));

        $this->assertSame(1, $restaurant->menuItems()->count());
    }
}
