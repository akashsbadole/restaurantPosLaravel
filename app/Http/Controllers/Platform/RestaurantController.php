<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function index(Request $request): View
    {
        $query = Restaurant::withCount('members')->latest('id');

        if ($request->filled('q')) {
            $q = $request->string('q');
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        return view('platform.restaurants.index', [
            'restaurants' => $query->paginate(15)->withQueryString(),
            'q' => $request->string('q'),
        ]);
    }

    public function toggleStatus(Restaurant $restaurant): RedirectResponse
    {
        $restaurant->forceFill([
            'status' => $restaurant->status === Restaurant::STATUS_ACTIVE
                ? Restaurant::STATUS_SUSPENDED
                : Restaurant::STATUS_ACTIVE,
        ])->save();

        return back()->with('status', __('Restaurant status updated.'));
    }

    public function impersonate(Restaurant $restaurant): RedirectResponse
    {
        $user = $restaurant->members()->orderBy('id')->first();

        if ($user === null) {
            return back()->with('error', __('This restaurant has no members.'));
        }

        auth()->login($user);
        request()->session()->put('current_restaurant_id', $restaurant->id);
        request()->session()->put('current_branch_id', $restaurant->defaultBranch()?->id);
        request()->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('status', __('Impersonating :name.', ['name' => $restaurant->name]));
    }

    public function extendTrial(Restaurant $restaurant): RedirectResponse
    {
        $subscription = $restaurant->subscriptions()->latest('id')->first();

        if ($subscription === null) {
            return back()->with('error', __('No subscription found.'));
        }

        $subscription->forceFill([
            'status' => Subscription::STATUS_TRIALING,
            'trial_ends_at' => ($subscription->trial_ends_at ?? now())->addDays(14),
        ])->save();

        return back()->with('status', __('Trial extended by 14 days.'));
    }
}
