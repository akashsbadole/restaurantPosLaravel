<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_owner_can_view_users_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Staff & roles');
    }

    public function test_manager_can_view_users_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.users.index'))
            ->assertOk();
    }

    public function test_cashier_cannot_access_users_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_waiter_cannot_access_users_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_kitchen_cannot_access_users_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_owner_can_invite_new_member(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.users.store'), [
                'email' => 'newstaff@example.com',
                'role' => 'cashier',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', ['email' => 'newstaff@example.com']);
        $newUser = User::where('email', 'newstaff@example.com')->first();
        $this->assertTrue($restaurant->members()->whereKey($newUser->id)->exists());
        $this->assertSame(RestaurantRole::Cashier->value, $restaurant->members()->whereKey($newUser->id)->first()->pivot->role);
    }

    public function test_owner_can_invite_existing_user(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.users.store'), [
                'email' => 'existing@example.com',
                'role' => 'waiter',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertTrue($restaurant->members()->whereKey($existingUser->id)->exists());
        $this->assertSame(RestaurantRole::Waiter->value, $restaurant->members()->whereKey($existingUser->id)->first()->pivot->role);
    }

    public function test_invite_fails_if_user_already_member(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $existingUser = User::factory()->create(['email' => 'member@example.com']);
        $restaurant->attachMember($existingUser, RestaurantRole::Cashier);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.users.store'), [
                'email' => 'member@example.com',
                'role' => 'waiter',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
    }

    public function test_invite_validates_email_format(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.users.store'), [
                'email' => 'invalid-email',
                'role' => 'cashier',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_invite_validates_role(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.users.store'), [
                'email' => 'test@example.com',
                'role' => 'invalid_role',
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_owner_can_update_member_role(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.users.role', $cashier->id), ['role' => 'manager'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $pivot = $restaurant->members()->whereKey($cashier->id)->first()->pivot;
        $this->assertSame(RestaurantRole::Manager->value, $pivot->role);
    }

    public function test_manager_can_update_member_role(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($manager, $restaurant)
            ->put(route('admin.users.role', $cashier->id), ['role' => 'waiter'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $pivot = $restaurant->members()->whereKey($cashier->id)->first()->pivot;
        $this->assertSame(RestaurantRole::Waiter->value, $pivot->role);
    }

    public function test_cashier_cannot_update_member_role(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($cashier, $restaurant)
            ->put(route('admin.users.role', $waiter->id), ['role' => 'manager'])
            ->assertForbidden();
    }

    public function test_owner_cannot_demote_self(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->put(route('admin.users.role', $user->id), ['role' => 'manager'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $pivot = $restaurant->members()->whereKey($user->id)->first()->pivot;
        $this->assertSame(RestaurantRole::Owner->value, $pivot->role);
    }

    public function test_owner_can_remove_other_member(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->delete(route('admin.users.destroy', $cashier->id))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertFalse($restaurant->members()->whereKey($cashier->id)->exists());
    }

    public function test_owner_cannot_remove_self(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->delete(route('admin.users.destroy', $user->id))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($restaurant->members()->whereKey($user->id)->exists());
    }

    public function test_manager_can_remove_member(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($manager, $restaurant)
            ->delete(route('admin.users.destroy', $cashier->id))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertFalse($restaurant->members()->whereKey($cashier->id)->exists());
    }

    public function test_cashier_cannot_remove_member(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($cashier, $restaurant)
            ->delete(route('admin.users.destroy', $waiter->id))
            ->assertForbidden();
    }

    public function test_json_requests_work_for_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $response = $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.users.store'), [
                'email' => 'jsonstaff@example.com',
                'role' => 'cashier',
            ]);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseHas('users', ['email' => 'jsonstaff@example.com']);
    }

    public function test_json_requests_work_for_update_role(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $response = $this->actingAsMember($owner, $restaurant)
            ->putJson(route('admin.users.role', $cashier->id), ['role' => 'manager']);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $pivot = $restaurant->members()->whereKey($cashier->id)->first()->pivot;
        $this->assertSame(RestaurantRole::Manager->value, $pivot->role);
    }

    public function test_json_requests_work_for_destroy(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $response = $this->actingAsMember($owner, $restaurant)
            ->deleteJson(route('admin.users.destroy', $cashier->id));

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertFalse($restaurant->members()->whereKey($cashier->id)->exists());
    }

    public function test_cross_restaurant_member_access_returns_404(): void
    {
        [$ownerA, $restaurantA] = $this->setupOwner();
        [, $restaurantB] = $this->createOwnerWithRestaurant();
        $memberB = $this->attachMember($restaurantB, RestaurantRole::Cashier);

        $this->actingAsMember($ownerA, $restaurantA)
            ->put(route('admin.users.role', $memberB->id), ['role' => 'manager'])
            ->assertNotFound();

        $this->actingAsMember($ownerA, $restaurantA)
            ->delete(route('admin.users.destroy', $memberB->id))
            ->assertNotFound();
    }
}
