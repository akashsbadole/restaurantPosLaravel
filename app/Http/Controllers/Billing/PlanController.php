<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing\BillingService;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(BillingService $billing): View
    {
        $restaurant = $this->current->restaurant();
        $subscription = $restaurant->subscriptions()->with('plan')->latest('id')->first();

        return view('billing.plans', [
            'plans' => Plan::active()->get(),
            'subscription' => $subscription,
            'currentPlan' => $subscription?->plan,
            'trialDaysLeft' => $subscription !== null && $subscription->isTrialing()
                ? (int) now()->diffInDays($subscription->trial_ends_at, false)
                : null,
            'status' => $subscription?->status,
        ]);
    }

    public function store(int $planId, BillingService $billing): RedirectResponse
    {
        $plan = Plan::active()->findOrFail($planId);
        $restaurant = $this->current->restaurant();

        abort_unless($plan->price_paise === 0, 422, 'Paid plans require checkout.');

        $subscription = $restaurant->subscriptions()->latest('id')->first();

        $attributes = [
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'gateway' => null,
            'gateway_subscription_id' => null,
            'trial_ends_at' => null,
            'current_period_ends_at' => null,
            'canceled_at' => null,
        ];

        if ($subscription !== null) {
            $subscription->forceFill($attributes)->save();
        } else {
            $restaurant->subscriptions()->create($attributes);
        }

        return redirect()->route('admin.dashboard')->with('status', __('You are now on the Free plan.'));
    }
}
