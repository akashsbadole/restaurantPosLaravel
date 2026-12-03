<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(): View
    {
        return view('platform.subscriptions.index', [
            'subscriptions' => Subscription::with(['restaurant', 'plan'])->latest('id')->paginate(15),
            'payments' => Payment::with(['restaurant', 'plan'])->latest('id')->paginate(10, ['*'], 'payments'),
        ]);
    }

    public function extend(Subscription $subscription): RedirectResponse
    {
        $subscription->forceFill([
            'status' => Subscription::STATUS_TRIALING,
            'trial_ends_at' => ($subscription->trial_ends_at ?? now())->addDays(14),
            'current_period_ends_at' => null,
        ])->save();

        return back()->with('status', __('Subscription extended by 14 days.'));
    }
}
