<?php

namespace App\Http\Middleware;

use App\Services\Billing\BillingService;
use App\Support\CurrentRestaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('plan-limit:branches')
 * Blocks the action when the restaurant's effective plan limit is already reached.
 * `-1` in a plan's limits means unlimited. Single-store mode skips all checks.
 */
class EnforcePlanLimits
{
    public function __construct(
        private CurrentRestaurant $current,
        private BillingService $billing,
    ) {}

    public function handle(Request $request, Closure $next, string $limitKey): Response
    {
        if (config('billing.single_store')) {
            return $next($request);
        }

        $restaurant = $this->current->restaurant();
        $plan = $this->billing->effectivePlan($restaurant);

        if ($plan->isUnlimited($limitKey)) {
            return $next($request);
        }

        $limit = $plan->limit($limitKey);
        $usage = match ($limitKey) {
            'branches' => $restaurant->branches()->count(),
            'members' => $restaurant->members()->count(),
            'menu_items' => $restaurant->menuItems()->count(),
            default => 0,
        };

        if ($usage >= $limit) {
            return redirect()->route('billing.plans')->with(
                'error',
                __('Your :plan plan limit of :limit :key has been reached. Upgrade to continue.', [
                    'plan' => $plan->name,
                    'limit' => $limit,
                    'key' => $limitKey,
                ]),
            );
        }

        return $next($request);
    }
}
