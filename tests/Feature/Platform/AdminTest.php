<?php

namespace Tests\Feature\Platform;

use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlans();
    }

    private function actingAsPlatformAdmin(): static
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);

        return $this->actingAs($admin);
    }

    public function test_platform_admin_can_view_dashboard(): void
    {
        $this->actingAsPlatformAdmin()
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('Restaurants')
            ->assertSee('Subscriptions')
            ->assertSee('Revenue');
    }

    public function test_platform_admin_can_view_restaurants_index(): void
    {
        Restaurant::factory()->count(3)->create();

        $this->actingAsPlatformAdmin()
            ->get(route('platform.restaurants.index'))
            ->assertOk()
            ->assertSee('Restaurants');
    }

    public function test_platform_admin_can_search_restaurants(): void
    {
        Restaurant::factory()->create(['name' => 'Pizza Palace']);
        Restaurant::factory()->create(['name' => 'Burger Barn']);

        $this->actingAsPlatformAdmin()
            ->get(route('platform.restaurants.index', ['q' => 'Pizza']))
            ->assertOk()
            ->assertSee('Pizza Palace')
            ->assertDontSee('Burger Barn');
    }

    public function test_platform_admin_can_toggle_restaurant_status(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => Restaurant::STATUS_ACTIVE]);

        $this->actingAsPlatformAdmin()
            ->post(route('platform.restaurants.toggle', $restaurant))
            ->assertRedirect();

        $this->assertSame(Restaurant::STATUS_SUSPENDED, $restaurant->refresh()->status);

        $this->actingAsPlatformAdmin()
            ->post(route('platform.restaurants.toggle', $restaurant))
            ->assertRedirect();

        $this->assertSame(Restaurant::STATUS_ACTIVE, $restaurant->refresh()->status);
    }

    public function test_platform_admin_can_impersonate_restaurant_member(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsPlatformAdmin()
            ->post(route('platform.restaurants.impersonate', $restaurant))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($owner);
    }

    public function test_platform_admin_impersonate_fails_without_members(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->actingAsPlatformAdmin()
            ->post(route('platform.restaurants.impersonate', $restaurant))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_platform_admin_can_extend_restaurant_trial(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $subscription = $restaurant->subscriptions()->create([
            'plan_id' => Plan::where('code', Plan::SINGLE)->firstOrFail()->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $this->actingAsPlatformAdmin()
            ->post(route('platform.restaurants.extend-trial', $restaurant))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->refresh()->status);
        $this->assertNotNull($subscription->trial_ends_at);
    }

    public function test_platform_admin_extend_trial_fails_without_subscription(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->actingAsPlatformAdmin()
            ->post(route('platform.restaurants.extend-trial', $restaurant))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_platform_admin_can_view_subscriptions_index(): void
    {
        $this->actingAsPlatformAdmin()
            ->get(route('platform.subscriptions.index'))
            ->assertOk()
            ->assertSee('Subscriptions');
    }

    public function test_platform_admin_can_extend_subscription(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $subscription = $restaurant->subscriptions()->create([
            'plan_id' => Plan::where('code', Plan::SINGLE)->firstOrFail()->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $this->actingAsPlatformAdmin()
            ->post(route('platform.subscriptions.extend', $subscription))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->refresh()->status);
    }

    public function test_platform_admin_can_view_plans_index(): void
    {
        $this->actingAsPlatformAdmin()
            ->get(route('platform.plans.index'))
            ->assertOk()
            ->assertSee('Plans');
    }

    public function test_platform_admin_can_update_plan(): void
    {
        $plan = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $this->actingAsPlatformAdmin()
            ->put(route('platform.plans.update', $plan), [
                'name' => 'Updated Plan',
                'price_paise' => 50000,
                'interval' => 'monthly',
                'is_active' => true,
                'limits' => [
                    'branches' => 5,
                    'members' => 10,
                    'menu_items' => 100,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('Updated Plan', $plan->refresh()->name);
        $this->assertSame(50000, $plan->price_paise);
    }

    public function test_platform_admin_update_plan_validation(): void
    {
        $plan = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $this->actingAsPlatformAdmin()
            ->put(route('platform.plans.update', $plan), [
                'name' => '',
                'price_paise' => -100,
                'interval' => 'invalid',
            ])
            ->assertSessionHasErrors(['name', 'price_paise', 'interval']);
    }

    public function test_non_platform_admin_cannot_access_platform(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.dashboard'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_view_payments_in_subscriptions(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $plan = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $restaurant->subscriptions()->create([
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $this->actingAsPlatformAdmin()
            ->get(route('platform.subscriptions.index'))
            ->assertOk();
    }
}
