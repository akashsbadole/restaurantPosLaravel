<x-admin-layout>
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">
                {{ session('error') }}
            </div>
        @endif

        @if ($trialDaysLeft !== null && $trialDaysLeft <= 7)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                <span>{{ __('Your :days-day trial ends soon. Choose a plan to keep premium features.', ['days' => $trialDaysLeft]) }}</span>
                <a href="{{ route('billing.plans') }}" class="glass-btn glass-btn-primary !py-1.5 text-xs">{{ __('Choose a plan') }}</a>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 border border-slate-200 rounded-xl">
            @php
                $cards = [
                    ['label' => __('Current plan'), 'value' => $plan->name, 'sub' => $subscription?->isTrialing() ? __('Trial until :date', ['date' => $subscription->trial_ends_at->format('d M Y')]) : ($subscription?->current_period_ends_at?->format('d M Y') ?? '')],
                    ['label' => __('Today orders'), 'value' => $todayOrdersCount, 'sub' => __('Sales: :amount', ['amount' => number_format($todaySalesPaise/100,2).' '.$restaurant->currency])],
                    ['label' => __('Today collected'), 'value' => number_format($todayPaidPaise/100,2), 'sub' => __('Cash :cash | UPI :upi', ['cash' => number_format($todayCashPaise/100,0), 'upi' => number_format($todayUpiPaise/100,0)])],
                    ['label' => __('Today due'), 'value' => number_format($todayDuePaise/100,2), 'sub' => __('Low stock items: :count', ['count' => $lowStockCount])],
                ];
            @endphp

            @foreach ($cards as $card)
                <div class="glass-card p-5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $card['label'] }}</div>
                    <div class="mt-2 text-2xl font-extrabold text-black">{{ $card['value'] }}</div>
                    <div class="mt-1 text-xs text-slate-500">{{ $card['sub'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="glass-card p-6">
                <h2 class="font-bold text-black">{{ __('Setup checklist') }}</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($setupChecklist as $item)
                        <li class="flex items-center justify-between gap-3">
                            <span class="flex items-center gap-3 text-sm text-slate-600">
                                @if ($item['done'])
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                    </span>
                                @else
                                    <span class="h-5 w-5 rounded-full border-2 border-slate-300"></span>
                                @endif
                                {{ $item['label'] }}
                            </span>
                            @unless ($item['done'])
                                <a href="{{ $item['url'] }}" class="text-xs font-semibold text-brand-600 hover:underline">{{ __('Start') }}</a>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="glass-card p-6">
                <h2 class="font-bold text-black">{{ __('Quick actions') }}</h2>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <a href="{{ route('admin.menu.index') }}" class="glass-btn glass-btn-blue">{{ __('Menu') }}</a>
                    <a href="{{ route('admin.orders.index') }}" class="glass-btn glass-btn-blue">{{ __('Orders') }}</a>
                    <a href="{{ route('admin.reports.index') }}" class="glass-btn glass-btn-blue">{{ __('Reports') }}</a>
                    @if ($canManage)
                        <a href="{{ route('admin.users.index') }}" class="glass-btn glass-btn-blue">{{ __('Staff') }}</a>
                        <a href="{{ route('admin.settings') }}" class="glass-btn glass-btn-blue">{{ __('Settings') }}</a>
                    @endif
                    <a href="{{ route('billing.plans') }}" class="glass-btn glass-btn-blue">{{ __('Billing') }}</a>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
