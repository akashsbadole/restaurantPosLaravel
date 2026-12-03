<?php

namespace Tests\Feature;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class RestaurantAdminAccessTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_owner_can_view_admin_dashboard(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $response = $this->actingAsMember($user, $restaurant)->get('/admin');

        $response->assertOk();
    }

    public function test_cashier_cannot_access_settings_or_staff_pages(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get('/admin/settings')
            ->assertForbidden();

        $this->actingAsMember($cashier, $restaurant)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_manager_can_access_settings(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get('/admin/settings')
            ->assertOk();
    }

    public function test_user_without_restaurant_is_redirected_away_from_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect(route('profile.edit'));
    }

    public function test_foreign_restaurant_in_session_falls_back_to_own_restaurant(): void
    {
        $this->seedPlans();
        [$user, $ownRestaurant] = $this->createOwnerWithRestaurant();
        $foreign = Restaurant::factory()->create();

        $response = $this->actingAs($user)->withSession([
            'current_restaurant_id' => $foreign->id,
        ])->get('/admin');

        $response->assertOk();
        $response->assertSessionHas('current_restaurant_id', $ownRestaurant->id);
    }

    public function test_suspended_restaurant_is_redirected_with_error(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->forceFill(['status' => 'suspended'])->save();

        $this->actingAsMember($user, $restaurant)
            ->get('/admin')
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');
    }
}
