<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class TrialBannerTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_expired_trial_shows_subscribe_banner(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $restaurant->subscriptions()->create([
            'plan_id' => Plan::where('code', Plan::SINGLE)->value('id'),
            'status' => Subscription::STATUS_TRIALING,
            'trial_ends_at' => now()->subDay(),
            'current_period_ends_at' => now()->subDay(),
        ]);

        $response = $this->actingAsMember($owner, $restaurant)->get('/admin');

        $response->assertOk();
        $response->assertSee(__('Your 14-day trial has expired. Subscribe to keep premium features.'));
    }

    public function test_trial_ending_soon_shows_days_left_banner(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $restaurant->subscriptions()->create([
            'plan_id' => Plan::where('code', Plan::SINGLE)->value('id'),
            'status' => Subscription::STATUS_TRIALING,
            'trial_ends_at' => now()->addDays(3),
            'current_period_ends_at' => now()->addDays(3),
        ]);

        $response = $this->actingAsMember($owner, $restaurant)->get('/admin');

        $response->assertOk();
        $response->assertSee(__('Your :days-day trial ends soon. Choose a plan to keep premium features.', ['days' => 3]));
    }

    public function test_active_paid_subscription_shows_no_trial_banner(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $restaurant->subscriptions()->create([
            'plan_id' => Plan::where('code', Plan::SINGLE)->value('id'),
            'status' => Subscription::STATUS_ACTIVE,
            'trial_ends_at' => null,
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $response = $this->actingAsMember($owner, $restaurant)->get('/admin');

        $response->assertOk();
        $response->assertDontSee(__('Your 14-day trial has expired. Subscribe to keep premium features.'));
        $response->assertDontSee(__('Your :days-day trial ends soon. Choose a plan to keep premium features.', ['days' => 3]));
    }
}
