<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $revenue = Payment::where('status', Payment::STATUS_CAPTURED)->sum('amount_paise');

        return view('platform.dashboard', [
            'restaurantCount' => Restaurant::count(),
            'activeSubscriptions' => Subscription::whereIn('status', [
                Subscription::STATUS_ACTIVE,
                Subscription::STATUS_TRIALING,
            ])->count(),
            'paidSubscriptions' => Subscription::where('status', Subscription::STATUS_ACTIVE)->count(),
            'userCount' => User::count(),
            'revenuePaise' => (int) $revenue,
            'failedPayments' => Payment::where('status', Payment::STATUS_FAILED)->count(),
            'recentRestaurants' => Restaurant::latest('id')->take(8)->get(),
            'recentPayments' => Payment::with(['restaurant', 'plan'])->latest('id')->take(8)->get(),
        ]);
    }
}
