<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class PlatformAccessTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_platform_admin_sees_dashboard(): void
    {
        $this->seedPlans();
        $admin = User::factory()->create(['is_platform_admin' => true]);

        $this->actingAs($admin)
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('Restaurants');
    }

    public function test_regular_user_is_forbidden_from_platform(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.dashboard'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_suspend_and_restore_restaurant(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $restaurant = Restaurant::factory()->create();

        $this->actingAs($admin)
            ->post(route('platform.restaurants.toggle', $restaurant))
            ->assertRedirect();

        $this->assertSame('suspended', $restaurant->refresh()->status);

        $this->actingAs($admin)
            ->post(route('platform.restaurants.toggle', $restaurant))
            ->assertRedirect();

        $this->assertSame('active', $restaurant->refresh()->status);
    }
}
