<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Billing\BillingService;
use App\Support\CurrentRestaurant;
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
            'trialDaysLeft' => $subscription?->trialDaysLeft(),
            'status' => $subscription?->status,
        ]);
    }
}
