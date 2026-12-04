<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class BillingCheckoutTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['billing.gateway' => 'fake', 'billing.single_store' => false]);
    }

    public function test_plans_page_renders(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($user, $restaurant)
            ->get(route('billing.plans'))
            ->assertOk();
    }

    public function test_checkout_creates_pending_payment_and_redirects_to_fake_gateway(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $pro = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $response = $this->actingAsMember($user, $restaurant)->post(route('billing.checkout'), [
            'plan_id' => $pro->id,
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('/billing/checkout/fake/', $response->getTargetUrl());

        $payment = Payment::sole();
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame($pro->price_paise, $payment->amount_paise);
        $this->assertSame($restaurant->id, $payment->restaurant_id);
    }

    public function test_successful_fake_callback_activates_subscription(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $pro = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $this->actingAsMember($user, $restaurant)->post(route('billing.checkout'), [
            'plan_id' => $pro->id,
        ]);

        $payment = Payment::sole();

        $this->actingAsMember($user, $restaurant)->post(route('billing.callback'), [
            'gateway' => 'fake',
            'reference' => $payment->reference,
            'token' => hash('sha256', $payment->reference),
            'decision' => 'success',
        ])->assertRedirect(route('billing.result', [
            'reference' => $payment->reference,
            'status' => 'success',
        ]));

        $payment->refresh();
        $this->assertSame(Payment::STATUS_CAPTURED, $payment->status);

        $subscription = $restaurant->subscriptions()->latest('id')->firstOrFail();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertSame($pro->id, $subscription->plan_id);
        $this->assertTrue($subscription->current_period_ends_at->isFuture());
    }

    public function test_callback_with_bad_token_does_not_capture(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $pro = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $this->actingAsMember($user, $restaurant)->post(route('billing.checkout'), [
            'plan_id' => $pro->id,
        ]);

        $payment = Payment::sole();

        $this->actingAsMember($user, $restaurant)->post(route('billing.callback'), [
            'gateway' => 'fake',
            'reference' => $payment->reference,
            'token' => 'wrong-token',
            'decision' => 'success',
        ])->assertRedirect(route('billing.plans'));

        $this->assertSame(Payment::STATUS_PENDING, $payment->refresh()->status);
        $this->assertSame(0, $restaurant->subscriptions()->count());
    }

    public function test_zero_price_plan_cannot_be_checked_out(): void
    {
        $this->seed(PlanSeeder::class);
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $free = Plan::create(['code' => 'legacy_free', 'name' => 'Legacy Free', 'description' => '', 'price_paise' => 0, 'is_active' => true, 'currency' => 'INR', 'interval' => 'monthly', 'limits' => ['members' => 3, 'menu_items' => 50], 'sort_order' => 99]);

        $response = $this->actingAsMember($user, $restaurant)
            ->post(route('billing.checkout'), ['plan_id' => $free->id])
            ->assertRedirect(route('billing.plans'));

        $subscription = $restaurant->subscriptions()->latest('id')->first();
        $this->assertDatabaseMissing('subscriptions', ['plan_id' => $free->id]);
        $this->assertSame(0, Payment::count());
    }
}
