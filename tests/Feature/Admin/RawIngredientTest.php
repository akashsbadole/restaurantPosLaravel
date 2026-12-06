<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\RawIngredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class RawIngredientTest extends TestCase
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

    public function test_owner_can_view_raw_ingredients_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.raw.index'))
            ->assertOk()
            ->assertSee('Raw ingredients');
    }

    public function test_manager_can_view_raw_ingredients_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.raw.index'))
            ->assertOk();
    }

    public function test_cashier_cannot_view_raw_ingredients_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.raw.index'))
            ->assertForbidden();
    }

    public function test_owner_can_create_raw_ingredient(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.raw.store'), [
                'name' => 'Flour',
                'unit' => 'kg',
                'quantity' => 100,
                'reorder_point' => 10,
                'cost' => 50.00,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('raw_ingredients', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'unit' => 'kg',
            'quantity' => 100,
            'reorder_point' => 10,
            'cost_paise' => 5000,
        ]);
    }

    public function test_owner_can_create_raw_ingredient_with_minimal_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.raw.store'), [
                'name' => 'Salt',
                'quantity' => 50,
                'reorder_point' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $ingredient = RawIngredient::where('name', 'Salt')->first();
        $this->assertSame('Salt', $ingredient->name);
        $this->assertNull($ingredient->unit);
        $this->assertSame(50.0, $ingredient->quantity);
        $this->assertSame(5.0, $ingredient->reorder_point);
        $this->assertSame(0, $ingredient->cost_paise);
    }

    public function test_create_raw_ingredient_validates_required_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.raw.store'), [
                'name' => '',
                'quantity' => '',
                'reorder_point' => '',
            ])
            ->assertSessionHasErrors(['name', 'quantity', 'reorder_point']);
    }

    public function test_create_raw_ingredient_validates_numeric_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.raw.store'), [
                'name' => 'Sugar',
                'quantity' => -10,
                'reorder_point' => -5,
                'cost' => -1,
            ])
            ->assertSessionHasErrors(['quantity', 'reorder_point', 'cost']);
    }

    public function test_owner_can_update_raw_ingredient(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'unit' => 'kg',
            'quantity' => 100,
            'reorder_point' => 10,
            'cost_paise' => 5000,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->put(route('admin.raw.update', $ingredient), [
                'name' => 'Wheat Flour',
                'unit' => 'kg',
                'quantity' => 200,
                'reorder_point' => 20,
                'cost' => 60.00,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $ingredient->refresh();
        $this->assertSame('Wheat Flour', $ingredient->name);
        $this->assertSame(200.0, $ingredient->quantity);
        $this->assertSame(20.0, $ingredient->reorder_point);
        $this->assertSame(6000, $ingredient->cost_paise);
    }

    public function test_manager_can_update_raw_ingredient(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($manager, $restaurant)
            ->put(route('admin.raw.update', $ingredient), [
                'name' => 'Wheat Flour',
                'quantity' => 100,
                'reorder_point' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('Wheat Flour', $ingredient->fresh()->name);
    }

    public function test_cashier_cannot_update_raw_ingredient(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($cashier, $restaurant)
            ->put(route('admin.raw.update', $ingredient), ['name' => 'Wheat Flour'])
            ->assertForbidden();
    }

    public function test_owner_can_delete_raw_ingredient(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->delete(route('admin.raw.destroy', $ingredient))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('raw_ingredients', ['id' => $ingredient->id]);
    }

    public function test_manager_can_delete_raw_ingredient(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($manager, $restaurant)
            ->delete(route('admin.raw.destroy', $ingredient))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('raw_ingredients', ['id' => $ingredient->id]);
    }

    public function test_cashier_cannot_delete_raw_ingredient(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($cashier, $restaurant)
            ->delete(route('admin.raw.destroy', $ingredient))
            ->assertForbidden();
    }

    public function test_cross_restaurant_ingredient_access_returns_404(): void
    {
        [$ownerA, $restaurantA] = $this->setupOwner();
        [, $restaurantB] = $this->createOwnerWithRestaurant();
        $ingredientB = RawIngredient::create([
            'restaurant_id' => $restaurantB->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($ownerA, $restaurantA)
            ->put(route('admin.raw.update', $ingredientB), ['name' => 'Hacked'])
            ->assertNotFound();

        $this->actingAsMember($ownerA, $restaurantA)
            ->delete(route('admin.raw.destroy', $ingredientB))
            ->assertNotFound();
    }

    public function test_json_requests_work_for_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $response = $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.raw.store'), [
                'name' => 'Flour',
                'unit' => 'kg',
                'quantity' => 100,
                'reorder_point' => 10,
                'cost' => 50.00,
            ]);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseHas('raw_ingredients', ['restaurant_id' => $restaurant->id, 'name' => 'Flour']);
    }

    public function test_json_requests_work_for_update(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $response = $this->actingAsMember($user, $restaurant)
            ->putJson(route('admin.raw.update', $ingredient), [
                'name' => 'Wheat Flour',
                'quantity' => 100,
                'reorder_point' => 10,
            ]);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertSame('Wheat Flour', $ingredient->fresh()->name);
    }

    public function test_json_requests_work_for_destroy(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $response = $this->actingAsMember($user, $restaurant)
            ->deleteJson(route('admin.raw.destroy', $ingredient));

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseMissing('raw_ingredients', ['id' => $ingredient->id]);
    }

    public function test_audit_log_created_on_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.raw.store'), [
                'name' => 'Flour',
                'quantity' => 100,
                'reorder_point' => 10,
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ingredient.created',
            'auditable_type' => RawIngredient::class,
        ]);
    }

    public function test_audit_log_created_on_update(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = RawIngredient::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->put(route('admin.raw.update', $ingredient), [
                'name' => 'Wheat Flour',
                'quantity' => 200,
                'reorder_point' => 20,
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ingredient.updated',
            'auditable_type' => RawIngredient::class,
            'auditable_id' => $ingredient->id,
        ]);
    }
}
