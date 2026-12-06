<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\DiningTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class DiningTableTest extends TestCase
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

    public function test_owner_can_view_tables_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.tables.index'))
            ->assertOk()
            ->assertSee('Tables');
    }

    public function test_manager_can_view_tables_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.tables.index'))
            ->assertOk();
    }

    public function test_cashier_cannot_view_tables_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.tables.index'))
            ->assertForbidden();
    }

    public function test_waiter_cannot_view_tables_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.tables.index'))
            ->assertForbidden();
    }

    public function test_owner_can_create_table(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.tables.store'), ['name' => 'T1'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('dining_tables', [
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);
    }

    public function test_owner_can_create_table_with_waiter_and_manager(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.tables.store'), [
                'name' => 'T2',
                'waiter_id' => $waiter->id,
                'manager_id' => $manager->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $table = DiningTable::where('name', 'T2')->first();
        $this->assertSame($waiter->id, $table->waiter_id);
        $this->assertSame($manager->id, $table->manager_id);
    }

    public function test_create_table_validates_name_required(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.tables.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_create_table_validates_name_max_50(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.tables.store'), ['name' => str_repeat('a', 51)])
            ->assertSessionHasErrors('name');
    }

    public function test_create_table_validates_waiter_must_be_waiter_role(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.tables.store'), [
                'name' => 'T3',
                'waiter_id' => $cashier->id,
            ])
            ->assertStatus(422);
    }

    public function test_create_table_validates_manager_must_be_owner_or_manager_role(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.tables.store'), [
                'name' => 'T4',
                'manager_id' => $waiter->id,
            ])
            ->assertStatus(422);
    }

    public function test_owner_can_update_table(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($user, $restaurant)
            ->put(route('admin.tables.update', $table), [
                'name' => 'Table 1',
                'waiter_id' => $waiter->id,
                'is_active' => false,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $table->refresh();
        $this->assertSame('Table 1', $table->name);
        $this->assertSame($waiter->id, $table->waiter_id);
        $this->assertFalse($table->is_active);
    }

    public function test_manager_can_update_table(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $this->actingAsMember($manager, $restaurant)
            ->put(route('admin.tables.update', $table), ['name' => 'Table 1'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('Table 1', $table->fresh()->name);
    }

    public function test_cashier_cannot_update_table(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $this->actingAsMember($cashier, $restaurant)
            ->put(route('admin.tables.update', $table), ['name' => 'Table 1'])
            ->assertForbidden();
    }

    public function test_owner_can_delete_table(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->delete(route('admin.tables.destroy', $table))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('dining_tables', ['id' => $table->id]);
    }

    public function test_manager_can_delete_table(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $this->actingAsMember($manager, $restaurant)
            ->delete(route('admin.tables.destroy', $table))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('dining_tables', ['id' => $table->id]);
    }

    public function test_cashier_cannot_delete_table(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $this->actingAsMember($cashier, $restaurant)
            ->delete(route('admin.tables.destroy', $table))
            ->assertForbidden();
    }

    public function test_cross_restaurant_table_access_returns_404(): void
    {
        [$ownerA, $restaurantA] = $this->setupOwner();
        [, $restaurantB] = $this->createOwnerWithRestaurant();
        $tableB = DiningTable::create([
            'restaurant_id' => $restaurantB->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $this->actingAsMember($ownerA, $restaurantA)
            ->put(route('admin.tables.update', $tableB), ['name' => 'Hacked'])
            ->assertNotFound();

        $this->actingAsMember($ownerA, $restaurantA)
            ->delete(route('admin.tables.destroy', $tableB))
            ->assertNotFound();
    }

    public function test_json_requests_work_for_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $response = $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.tables.store'), ['name' => 'T1']);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseHas('dining_tables', ['restaurant_id' => $restaurant->id, 'name' => 'T1']);
    }

    public function test_json_requests_work_for_update(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $response = $this->actingAsMember($user, $restaurant)
            ->putJson(route('admin.tables.update', $table), ['name' => 'Table 1']);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertSame('Table 1', $table->fresh()->name);
    }

    public function test_json_requests_work_for_destroy(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $response = $this->actingAsMember($user, $restaurant)
            ->deleteJson(route('admin.tables.destroy', $table));

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseMissing('dining_tables', ['id' => $table->id]);
    }

    public function test_floor_plan_renders_for_owner(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.tables.floor'))
            ->assertOk()
            ->assertSee('Floor plan')
            ->assertSee('T1');
    }

    public function test_floor_plan_shows_table_status(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $table = DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);

        // Create an order for this table
        $item = $restaurant->menuItems()->create([
            'name' => 'Tea',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'dine_in',
            'dining_table_id' => $table->id,
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ]);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.tables.floor'))
            ->assertOk()
            ->assertSee('T1');
    }

    public function test_inactive_tables_not_shown_on_floor_plan(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'is_active' => true,
        ]);
        DiningTable::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T2',
            'is_active' => false,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.tables.floor'))
            ->assertOk()
            ->assertSee('T1')
            ->assertDontSee('T2');
    }
}
