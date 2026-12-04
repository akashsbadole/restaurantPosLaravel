<?php

namespace Tests\Feature;

use App\Enums\RestaurantRole;
use App\Http\Middleware\EnforcePlanLimits;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_single_plan_allows_unlimited_members(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $single = Plan::where('code', Plan::SINGLE)->firstOrFail();
        $restaurant->subscriptions()->create([
            'plan_id' => $single->id,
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

    public function test_effective_plan_falls_back_to_single_without_subscription(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();

        $plan = app(BillingService::class)->effectivePlan($restaurant);

        $this->assertSame(Plan::SINGLE, $plan->code);
    }
}
