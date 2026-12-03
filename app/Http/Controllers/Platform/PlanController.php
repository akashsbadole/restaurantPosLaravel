<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('platform.plans.index', [
            'plans' => Plan::withCount('subscriptions')->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price_paise' => ['required', 'integer', 'min:0'],
            'interval' => ['required', 'in:monthly,yearly'],
            'is_active' => ['sometimes', 'boolean'],
            'limits.branches' => ['required', 'integer'],
            'limits.members' => ['required', 'integer'],
            'limits.menu_items' => ['required', 'integer'],
        ]);

        $plan->forceFill([
            'name' => $validated['name'],
            'price_paise' => $validated['price_paise'],
            'interval' => $validated['interval'],
            'is_active' => $request->boolean('is_active'),
            'limits' => [
                'branches' => (int) $validated['limits']['branches'],
                'members' => (int) $validated['limits']['members'],
                'menu_items' => (int) $validated['limits']['menu_items'],
            ],
        ])->save();

        return redirect()->route('platform.plans.index')->with('status', __('Plan updated.'));
    }
}
