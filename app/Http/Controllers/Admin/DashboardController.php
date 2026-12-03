<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingService;
use App\Support\CurrentRestaurant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function __invoke(BillingService $billing): View
    {
        $restaurant = $this->current->restaurant();
        $subscription = $restaurant->subscriptions()->with('plan')->latest('id')->first();
        $plan = $billing->effectivePlan($restaurant);
        $branch = $this->current->branch();
        $canManage = $this->current->canManage();

        $checklist = [];

        if ($canManage) {
            $checklist = [
                ['label' => __('Restaurant profile'), 'done' => $restaurant->name !== '', 'url' => route('admin.settings')],
                ['label' => __('WhatsApp number for guest orders'), 'done' => $restaurant->setting('whatsapp_number') !== null, 'url' => route('admin.settings')],
                ['label' => __('Invite your staff'), 'done' => $restaurant->members()->count() > 1, 'url' => route('admin.users.index')],
            ];
        }

        $checklist[] = ['label' => __('Build your menu'), 'done' => $restaurant->menuItems()->count() > 0, 'url' => route('admin.menu.index')];
        $checklist[] = ['label' => __('Choose a plan'), 'done' => $subscription !== null && $subscription->status !== 'trialing', 'url' => route('billing.plans')];

        return view('admin.dashboard', [
            'restaurant' => $restaurant,
            'subscription' => $subscription,
            'plan' => $plan,
            'branch' => $branch,
            'canManage' => $canManage,
            'memberCount' => $restaurant->members()->count(),
            'branchCount' => $restaurant->branches()->count(),
            'trialDaysLeft' => $subscription?->isTrialing()
                ? (int) now()->diffInDays($subscription->trial_ends_at, false)
                : null,
            'setupChecklist' => $checklist,
        ]);
    }
}
