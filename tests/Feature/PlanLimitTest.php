<?php

namespace Tests\Feature;

use App\Enums\RestaurantRole;
use App\Http\Middleware\EnforcePlanLimits;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class PlanLimitTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['billing.single_store' => false]);
    }

    private function runLimit(Request $request, string $limitKey): Response
    {
        return app(EnforcePlanLimits::class)->handle(
            $request,
            fn (): Response => new Response('allowed'),
            $limitKey,
        );
    }

    public function test_free_plan_blocks_when_member_limit_reached(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->attachMember(User::factory()->create(), RestaurantRole::Cashier);
        $restaurant->attachMember(User::factory()->create(), RestaurantRole::Waiter);

        $this->assertSame(3, $restaurant->members()->count());

        $current = app(CurrentRestaurant::class);
        $current->setUser($owner);
        $current->setRestaurant($restaurant);

        $response = $this->runLimit(Request::create('/admin/branches'), 'members');

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(route('billing.plans'), $response->getTargetUrl());
    }

    public function test_business_plan_allows_unlimited_members(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $business = Plan::where('code', Plan::BUSINESS)->firstOrFail();
        $restaurant->subscriptions()->create([
            'plan_id' => $business->id,
            'status' => 'active',
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $restaurant->attachMember(User::factory()->create(), RestaurantRole::Cashier);
        $restaurant->attachMember(User::factory()->create(), RestaurantRole::Waiter);
        $restaurant->attachMember(User::factory()->create(), RestaurantRole::Kitchen);

        $current = app(CurrentRestaurant::class);
        $current->setUser($owner);
        $current->setRestaurant($restaurant);

        $response = $this->runLimit(Request::create('/admin/branches'), 'members');

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_single_store_mode_skips_limits(): void
    {
        config(['billing.single_store' => true]);

        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $current = app(CurrentRestaurant::class);
        $current->setUser($owner);
        $current->setRestaurant($restaurant);

        $response = $this->runLimit(Request::create('/admin/branches'), 'members');

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_effective_plan_falls_back_to_free_without_subscription(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();

        $plan = app(BillingService::class)->effectivePlan($restaurant);

        $this->assertSame(Plan::FREE, $plan->code);
    }
}
