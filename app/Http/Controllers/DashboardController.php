<?php

namespace App\Http\Controllers;

use App\Services\Billing\BillingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BillingService $billing): View
    {
        $user = $request->user();

        $restaurantId = $request->session()->get('current_restaurant_id');
        $restaurant = $restaurantId !== null
            ? $user->restaurants()->whereKey($restaurantId)->first()
            : null;
        $restaurant ??= $user->restaurants()->first();

        if ($restaurant === null) {
            return view('dashboard', [
                'restaurant' => null,
                'widgets' => [],
                'recentOrders' => collect(),
                'quickActions' => [],
            ]);
        }

        $todayOrders = $restaurant->orders()->whereDate('created_at', today())->get();
        $recentOrders = $restaurant->orders()->with('items')->latest('id')->take(5)->get();
        $plan = $billing->effectivePlan($restaurant);

        $widgets = [
            [
                'label' => __("Today's revenue"),
                'value' => '₹'.number_format($todayOrders->sum('total_paise') / 100, 0),
                'sub' => __('gross sales today'),
                'icon' => 'M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6',
                'color' => 'emerald',
            ],
            [
                'label' => __("Today's orders"),
                'value' => $todayOrders->count(),
                'sub' => __('orders placed today'),
                'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 4.6a1 1 0 00.9 1.4H17M10 21a1 1 0 100-2m7 2a1 1 0 100-2',
                'color' => 'sky',
            ],
            [
                'label' => __('Menu items'),
                'value' => $restaurant->menuItems()->count(),
                'sub' => __('items on your menu'),
                'icon' => 'M4 6h16M4 12h16M4 18h16',
                'color' => 'violet',
            ],
            [
                'label' => __('Team members'),
                'value' => $restaurant->members()->count(),
                'sub' => __('staff accounts'),
                'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 100-8 4 4 0 000 8z',
                'color' => 'amber',
            ],
        ];

        $quickActions = [
            ['label' => __('View orders'), 'url' => route('admin.orders.index')],
            ['label' => __('Reports'), 'url' => route('admin.reports.index')],
            ['label' => __('Menu'), 'url' => route('admin.menu.index')],
            ['label' => __('Kitchen display'), 'url' => route('admin.kitchen.index')],
            ['label' => __('Inventory'), 'url' => route('admin.inventory.index')],
            ['label' => __('QR menu'), 'url' => route('admin.qr-menu.index')],
        ];

        if ($user->canManage($restaurant)) {
            $quickActions[] = ['label' => __('Staff & roles'), 'url' => route('admin.users.index')];
            $quickActions[] = ['label' => __('Settings'), 'url' => route('admin.settings')];
        }

        $quickActions[] = ['label' => __('Billing'), 'url' => route('billing.plans')];

        return view('dashboard', [
            'restaurant' => $restaurant,
            'plan' => $plan,
            'widgets' => $widgets,
            'recentOrders' => $recentOrders,
            'quickActions' => $quickActions,
        ]);
    }
}
