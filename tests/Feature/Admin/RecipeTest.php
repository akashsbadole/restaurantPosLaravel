<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\RecipeItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class RecipeTest extends TestCase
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

    public function test_owner_can_view_recipes_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.recipes.index'))
            ->assertOk()
            ->assertSee('Recipes');
    }

    public function test_manager_can_view_recipes_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.recipes.index'))
            ->assertOk();
    }

    public function test_cashier_cannot_view_recipes_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.recipes.index'))
            ->assertForbidden();
    }

    public function test_owner_can_attach_ingredient_to_menu_item(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'unit' => 'kg',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.recipes.store'), [
                'menu_item_id' => $menuItem->id,
                'raw_ingredient_id' => $ingredient->id,
                'qty' => 0.5,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('recipe_items', [
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 0.5,
        ]);
    }

    public function test_owner_can_update_recipe_quantity(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'unit' => 'kg',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $recipe = RecipeItem::create([
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 0.5,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.recipes.store'), [
                'menu_item_id' => $menuItem->id,
                'raw_ingredient_id' => $ingredient->id,
                'qty' => 1.0,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('recipe_items', [
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 1.0,
        ]);
        $this->assertSame(1, RecipeItem::count());
    }

    public function test_store_validates_menu_item_belongs_to_restaurant(): void
    {
        [$ownerA, $restaurantA] = $this->setupOwner();
        [, $restaurantB] = $this->createOwnerWithRestaurant();
        $ingredientB = $restaurantB->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItemA = $restaurantA->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($ownerA, $restaurantA)
            ->post(route('admin.recipes.store'), [
                'menu_item_id' => $menuItemA->id,
                'raw_ingredient_id' => $ingredientB->id,
                'qty' => 0.5,
            ])
            ->assertSessionHasErrors('raw_ingredient_id');
    }

    public function test_store_validates_ingredient_belongs_to_restaurant(): void
    {
        [$ownerA, $restaurantA] = $this->setupOwner();
        [, $restaurantB] = $this->createOwnerWithRestaurant();
        $menuItemB = $restaurantB->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $ingredientA = $restaurantA->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);

        $this->actingAsMember($ownerA, $restaurantA)
            ->post(route('admin.recipes.store'), [
                'menu_item_id' => $menuItemB->id,
                'raw_ingredient_id' => $ingredientA->id,
                'qty' => 0.5,
            ])
            ->assertSessionHasErrors('menu_item_id');
    }

    public function test_store_validates_required_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.recipes.store'), [
                'menu_item_id' => '',
                'raw_ingredient_id' => '',
                'qty' => '',
            ])
            ->assertSessionHasErrors(['menu_item_id', 'raw_ingredient_id', 'qty']);
    }

    public function test_store_validates_qty_minimum(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.recipes.store'), [
                'menu_item_id' => $menuItem->id,
                'raw_ingredient_id' => $ingredient->id,
                'qty' => 0,
            ])
            ->assertSessionHasErrors('qty');
    }

    public function test_owner_can_delete_recipe_ingredient(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $recipe = RecipeItem::create([
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 0.5,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->delete(route('admin.recipes.destroy', $recipe->id))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('recipe_items', ['id' => $recipe->id]);
    }

    public function test_manager_can_delete_recipe_ingredient(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $recipe = RecipeItem::create([
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 0.5,
        ]);

        $this->actingAsMember($manager, $restaurant)
            ->delete(route('admin.recipes.destroy', $recipe->id))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('recipe_items', ['id' => $recipe->id]);
    }

    public function test_cashier_cannot_delete_recipe_ingredient(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $recipe = RecipeItem::create([
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 0.5,
        ]);

        $this->actingAsMember($cashier, $restaurant)
            ->delete(route('admin.recipes.destroy', $recipe->id))
            ->assertForbidden();
    }

    public function test_cross_restaurant_recipe_access_returns_404(): void
    {
        [$ownerA, $restaurantA] = $this->setupOwner();
        [, $restaurantB] = $this->createOwnerWithRestaurant();
        $ingredientB = $restaurantB->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItemB = $restaurantB->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $recipeB = RecipeItem::create([
            'menu_item_id' => $menuItemB->id,
            'raw_ingredient_id' => $ingredientB->id,
            'qty' => 0.5,
        ]);

        $this->actingAsMember($ownerA, $restaurantA)
            ->delete(route('admin.recipes.destroy', $recipeB->id))
            ->assertNotFound();
    }

    public function test_json_requests_work_for_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $response = $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.recipes.store'), [
                'menu_item_id' => $menuItem->id,
                'raw_ingredient_id' => $ingredient->id,
                'qty' => 0.5,
            ]);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseHas('recipe_items', [
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 0.5,
        ]);
    }

    public function test_json_requests_work_for_destroy(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);
        $recipe = RecipeItem::create([
            'menu_item_id' => $menuItem->id,
            'raw_ingredient_id' => $ingredient->id,
            'qty' => 0.5,
        ]);

        $response = $this->actingAsMember($user, $restaurant)
            ->deleteJson(route('admin.recipes.destroy', $recipe->id));

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseMissing('recipe_items', ['id' => $recipe->id]);
    }

    public function test_audit_log_created_on_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $ingredient = $restaurant->rawIngredients()->create([
            'name' => 'Flour',
            'quantity' => 100,
            'reorder_point' => 10,
        ]);
        $menuItem = $restaurant->menuItems()->create([
            'name' => 'Bread',
            'price_paise' => 5000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.recipes.store'), [
                'menu_item_id' => $menuItem->id,
                'raw_ingredient_id' => $ingredient->id,
                'qty' => 0.5,
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'recipe.attached',
        ]);
    }
}
