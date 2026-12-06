<?php

namespace Tests\Feature\Admin;

use App\Enums\InventoryStatus;
use App\Enums\RestaurantRole;
use App\Models\Inventory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlans();
    }

    /** @return array{0: User, 1: Restaurant} */
    private function setupOwner(): array
    {
        return $this->createOwnerWithRestaurant();
    }

    private function createMenuItem(Restaurant $restaurant, array $attributes = []): MenuItem
    {
        $category = $restaurant->menuCategories()->create(['name' => fake()->word()]);

        return $restaurant->menuItems()->create(array_merge([
            'category_id' => $category->id,
            'name' => fake()->word().' '.fake()->word(),
            'price_paise' => fake()->numberBetween(100, 50000),
            'is_available' => true,
        ], $attributes));
    }

    public function test_owner_can_view_inventory_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);
        Inventory::create([
            'restaurant_id' => $restaurant->id,
            'menu_item_id' => $item->id,
            'quantity' => 100,
            'reorder_point' => 10,
            'max_stock' => 500,
            'status' => InventoryStatus::InStock,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee('Inventory')
            ->assertSee($item->name);
    }

    public function test_manager_can_view_inventory_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.inventory.index'))
            ->assertOk();
    }

    public function test_cashier_can_view_inventory_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.inventory.index'))
            ->assertOk();
    }

    public function test_waiter_can_view_inventory_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.inventory.index'))
            ->assertOk();
    }

    public function test_kitchen_can_view_inventory_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.inventory.index'))
            ->assertOk();
    }

    public function test_owner_can_update_inventory(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 50,
                'reorder_point' => 5,
                'max_stock' => 200,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inventories', [
            'restaurant_id' => $restaurant->id,
            'menu_item_id' => $item->id,
            'quantity' => 50,
            'reorder_point' => 5,
            'max_stock' => 200,
            'status' => InventoryStatus::InStock->value,
        ]);
    }

    public function test_owner_can_update_inventory_to_out_of_stock(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 0,
                'reorder_point' => 5,
                'max_stock' => 200,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inventories', [
            'restaurant_id' => $restaurant->id,
            'menu_item_id' => $item->id,
            'quantity' => 0,
            'status' => InventoryStatus::OutOfStock->value,
        ]);
    }

    public function test_owner_can_update_inventory_to_low_stock(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 3,
                'reorder_point' => 5,
                'max_stock' => 200,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inventories', [
            'restaurant_id' => $restaurant->id,
            'menu_item_id' => $item->id,
            'quantity' => 3,
            'status' => InventoryStatus::LowStock->value,
        ]);
    }

    public function test_manager_can_update_inventory(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($manager, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 75,
                'reorder_point' => 10,
                'max_stock' => 300,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inventories', [
            'restaurant_id' => $restaurant->id,
            'menu_item_id' => $item->id,
            'quantity' => 75,
        ]);
    }

    public function test_cashier_can_update_inventory(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($cashier, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 60,
                'reorder_point' => 10,
                'max_stock' => 300,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_waiter_can_update_inventory(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($waiter, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 60,
                'reorder_point' => 10,
                'max_stock' => 300,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_kitchen_can_update_inventory(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($kitchen, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 60,
                'reorder_point' => 10,
                'max_stock' => 300,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_validation_requires_quantity(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'reorder_point' => 10,
                'max_stock' => 200,
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_validation_requires_reorder_point(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 50,
                'max_stock' => 200,
            ])
            ->assertSessionHasErrors('reorder_point');
    }

    public function test_validation_quantity_must_be_integer(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 'not-a-number',
                'reorder_point' => 10,
                'max_stock' => 200,
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_validation_quantity_min_zero(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => -1,
                'reorder_point' => 10,
                'max_stock' => 200,
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_cross_tenant_inventory_isolation(): void
    {
        [$owner1, $restaurant1] = $this->setupOwner();
        [$owner2, $restaurant2] = $this->setupOwner();

        $item1 = $this->createMenuItem($restaurant1);
        $item2 = $this->createMenuItem($restaurant2);

        $this->actingAsMember($owner1, $restaurant1)
            ->put(route('admin.inventory.update', $item1), [
                'quantity' => 100,
                'reorder_point' => 10,
                'max_stock' => 500,
            ]);

        $this->assertDatabaseHas('inventories', [
            'restaurant_id' => $restaurant1->id,
            'menu_item_id' => $item1->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseMissing('inventories', [
            'restaurant_id' => $restaurant2->id,
            'menu_item_id' => $item1->id,
        ]);

        // Try to update item from restaurant2 via restaurant1's context
        $this->actingAsMember($owner1, $restaurant1)
            ->put(route('admin.inventory.update', $item2), [
                'quantity' => 200,
                'reorder_point' => 10,
                'max_stock' => 500,
            ])
            ->assertNotFound();
    }

    public function test_inventory_update_returns_json_for_api_requests(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        $response = $this->actingAsMember($owner, $restaurant)
            ->putJson(route('admin.inventory.update', $item), [
                'quantity' => 150,
                'reorder_point' => 15,
                'max_stock' => 600,
            ]);

        $response->assertOk()
            ->assertJson(['status' => 'Inventory updated for '.$item->name]);
    }

    public function test_inventory_status_calculations(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $item = $this->createMenuItem($restaurant);

        // Test InStock
        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 100,
                'reorder_point' => 10,
                'max_stock' => 500,
            ]);
        $inventory = Inventory::first();
        $this->assertTrue($inventory->isInStock());
        $this->assertFalse($inventory->isLowStock());
        $this->assertFalse($inventory->isOutOfStock());

        // Test LowStock
        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 5,
                'reorder_point' => 10,
                'max_stock' => 500,
            ]);
        $inventory->refresh();
        $this->assertTrue($inventory->isLowStock());
        $this->assertFalse($inventory->isInStock());
        $this->assertFalse($inventory->isOutOfStock());

        // Test OutOfStock
        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.inventory.update', $item), [
                'quantity' => 0,
                'reorder_point' => 10,
                'max_stock' => 500,
            ]);
        $inventory->refresh();
        $this->assertTrue($inventory->isOutOfStock());
        $this->assertFalse($inventory->isInStock());
        $this->assertFalse($inventory->isLowStock());
    }
}
