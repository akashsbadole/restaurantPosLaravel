@php
    $isPlatform = request()->routeIs('platform.*');
    $restaurantId = session('current_restaurant_id');
    $canManage = $restaurantId !== null && Auth::user()->restaurants()
        ->whereKey($restaurantId)
        ->whereIn('restaurant_user.role', ['owner', 'manager'])
        ->exists();

    $adminNav = [
        ['route' => 'admin.dashboard', 'label' => __('Dashboard'), 'icon' => 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h5m-6-1v-4h4v4m-4 0h4m2-1v4h4a1 1 0 001-1v-4m-4 4h4m0 0v-4'],
        ['route' => 'admin.pos.index', 'label' => __('POS'), 'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 4.6a1 1 0 00.9 1.4H17M10 21a1 1 0 100-2 1 1 0 000 2zm7 0a1 1 0 100-2 1 1 0 000 2z'],
        ['route' => 'admin.orders.index', 'label' => __('Orders'), 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 012-2M9 5a2 2 0 012-2h2a2 2 0 012-2'],
        ['route' => 'admin.customers.index', 'label' => __('Customers'), 'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 100-8 4 4 0 000 8z'],
        ['route' => 'admin.kitchen.index', 'label' => __('Kitchen'), 'icon' => 'M12 8.4V21m0-12.6L8.4 4.8M12 8.4l3.6-3.6M12 8.4V2m-7 10.5V21m0-12.5L1.5 4.7M5 12.5V2m14 10.5V21m0-12.5L16.5 4.7M19 12.5V2M2 16.5h20'],
        ['route' => 'admin.tables.index', 'label' => __('Tables'), 'icon' => 'M4 6h16M4 10h16M10 14h10M10 18h10M4 14h2v4H4v-4z'],
        ['route' => 'admin.tables.floor', 'label' => __('Floor plan'), 'icon' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        ['route' => 'admin.reservations.index', 'label' => __('Reservations'), 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['route' => 'admin.menu.index', 'label' => __('Menu'), 'icon' => 'M4 6h16M4 12h16M4 18h16'],
        ['route' => 'admin.qr-menu.index', 'label' => __('QR Menu'), 'icon' => 'M8 8a4 4 0 00-4 4v4a4 4 0 004 4h4a4 4 0 004-4v-4a4 4 0 00-4-4H8zM2 4.25a1.75 1.75 0 011.75-1.75h16a1.75 1.75 0 011.75 1.75v15.5a1.75 1.75 0 01-1.75 1.75h-16a1.75 1.75 0 01-1.75-1.75V4.25zM8 8a2 2 0 00-2 2v4a2 2 0 002 2h4a2 2 0 002-2v-4a2 2 0 00-2-2H8zM4.25 8a1.75 1.75 0 01-1.75-1.75v16a1.75 1.75 0 011.75 1.75h15.5a1.75 1.75 0 011.75 1.75v-16a1.75 1.75 0 01-1.75-1.75H4.25z'],
        ['route' => 'admin.inventory.index', 'label' => __('Inventory'), 'icon' => 'M14 2H6a2 2 0 01-2-2H2v20h20a2 2 0 012-2H14m0 0H2v-2a2 2 0 012-2h16a2 2 0 012 2v2z'],
        ['route' => 'admin.raw.index', 'label' => __('Raw ingredients'), 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['route' => 'admin.recipes.index', 'label' => __('Recipes'), 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253m18 0C19.168 5.477 17.246 5 15.5 5S12.168 5.477 11 6.253'],
        ['route' => 'admin.users.index', 'label' => __('Staff & roles'), 'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 100-8 4 4 0 000 8z'],
        ['route' => 'admin.staff.attendance', 'label' => __('Attendance'), 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['route' => 'admin.shifts.index', 'label' => __('Shifts & cash'), 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['route' => 'admin.expenses.index', 'label' => __('Expenses'), 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0 8a8 8 0 100-16 8 8 0 000 16z'],
        ['route' => 'admin.reports.index', 'label' => __('Reports'), 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['route' => 'admin.audit-logs.index', 'label' => __('Audit Logs'), 'icon' => 'M9 12h6m-6 4h6M7 4h7l5 5v11a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2z'],
        ['route' => 'admin.settings', 'label' => __('Settings'), 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
    ];

    if (! $canManage && ! Auth::user()->is_platform_admin) {
        $adminNav = array_values(array_filter($adminNav, fn ($item) => ! in_array($item['route'], [
            'admin.tables.index',
            'admin.customers.index',
            'admin.users.index',
            'admin.raw.index',
            'admin.recipes.index',
            'admin.expenses.index',
            'admin.audit-logs.index',
            'admin.settings',
        ], true)));
    }

    $platformNav = [
        ['route' => 'platform.dashboard', 'label' => __('Overview'), 'icon' => 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h5m-6-1v-4h4v4m-4 0h4m2-1v4h4a1 1 0 001-1v-4m-4 4h4m0 0v-4'],
        ['route' => 'platform.restaurants.index', 'label' => __('Restaurants'), 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
        ['route' => 'platform.subscriptions.index', 'label' => __('Subscriptions'), 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
        ['route' => 'platform.plans.index', 'label' => __('Plans'), 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 9v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];

    $nav = $isPlatform ? $platformNav : $adminNav;
    $activeRoute = request()->route()->getName();
@endphp

<div class="flex h-16 items-center gap-2 px-2" :class="sidebarExpanded ? '' : 'lg:justify-center lg:px-0'">
    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-slate-100 text-slate-600 font-bold">
        {{ mb_strtoupper(mb_substr(config('app.name', 'L'), 0, 1)) }}
    </span>
    <span x-show="sidebarExpanded" x-cloak class="font-bold text-slate-800 truncate">{{ config('app.name') }}</span>
</div>

<nav class="mt-4 flex-1 space-y-1">
    @foreach ($nav as $item)
        @php($active = str_starts_with((string) $activeRoute, rtrim($item['route'], '.index')))
        <a href="{{ route($item['route']) }}"
           :title="sidebarExpanded ? '' : @js($item['label'])"
           @class([
               'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors',
               'bg-blue-50 text-blue-700' => $active,
               'text-blue-500 hover:text-blue-600 hover:bg-slate-50' => ! $active,
           ])
           :class="sidebarExpanded ? '' : 'lg:justify-center lg:px-2'">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
            </svg>
            <span x-show="sidebarExpanded" x-cloak class="truncate">{{ $item['label'] }}</span>
        </a>
    @endforeach

    @if ($isPlatform)
        <a href="{{ route('admin.dashboard') }}"
           :title="sidebarExpanded ? '' : @js(__('Switch to restaurant admin'))"
           class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-blue-500 hover:text-blue-600 hover:bg-slate-50"
           :class="sidebarExpanded ? '' : 'lg:justify-center lg:px-2'">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5 5-5m6 10l5-5-5-5" />
            </svg>
            <span x-show="sidebarExpanded" x-cloak class="truncate">{{ __('Switch to restaurant admin') }}</span>
        </a>
    @endif
</nav>

<div class="mt-4 rounded-md bg-slate-50 p-3 text-xs text-slate-500" x-show="sidebarExpanded" x-cloak>
    {{ __('Signed in as') }}
    <div class="mt-1 truncate font-medium text-slate-400">{{ Auth::user()->email }}</div>
</div>
