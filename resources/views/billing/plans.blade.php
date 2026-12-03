<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-slate-800">{{ __('Plans & billing') }}</h1>
                <p class="text-sm text-slate-500">{{ __('14-day free trial on Business. Switch or cancel anytime.') }}</p>
            </div>

            @if ($status === \App\Models\Subscription::STATUS_TRIALING && $trialDaysLeft !== null)
                <span class="rounded-full bg-brand-100 px-3 py-1 text-sm font-semibold text-brand-700">
                    {{ __('Trial: :days days left', ['days' => $trialDaysLeft]) }}
                </span>
            @elseif ($currentPlan !== null)
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-700">
                    {{ __('Current plan: :plan', ['plan' => $currentPlan->name]) }}
                </span>
            @endif
        </div>
    </x-slot>

    @if (session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid gap-6 md:grid-cols-3">
        @foreach ($plans as $plan)
            @php
                $isCurrent = $currentPlan?->id === $plan->id;
                $isFree = $plan->price_paise === 0;
            @endphp
            <div @class([
                'glass-card relative flex flex-col p-6',
                'ring-2 ring-brand-500' => $isCurrent,
            ])>
                @if ($plan->code === 'pro')
                    <span class="absolute -top-3 end-4 rounded-full bg-brand-600 px-3 py-0.5 text-xs font-bold text-white shadow-lg shadow-brand-600/40">
                        {{ __('Popular') }}
                    </span>
                @endif

                <h2 class="text-xl font-bold text-slate-800">{{ $plan->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $plan->description }}</p>

                <div class="mt-4 text-3xl font-extrabold text-slate-900">
                    @if ($plan->price_paise === 0)
                        {{ __('Free') }}
                    @else
                        {{ number_format($plan->price_paise / 100, 0) }}
                        <span class="text-base font-semibold text-slate-500">{{ $plan->currency }}/{{ __($plan->interval) }}</span>
                    @endif
                </div>

                <ul class="mt-5 flex-1 space-y-2 text-sm text-slate-600">
                    @foreach (['branches' => __('branches'), 'members' => __('staff members'), 'menu_items' => __('menu items')] as $key => $label)
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            @if ($plan->isUnlimited($key))
                                {{ __('Unlimited :label', ['label' => $label]) }}
                            @else
                                {{ $plan->limit($key) }} {{ $label }}
                            @endif
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">
                    @if ($isCurrent)
                        <span class="glass-btn glass-btn-ghost w-full cursor-default opacity-70">{{ __('Current plan') }}</span>
                    @elseif ($isFree)
                        <form method="POST" action="{{ route('billing.choose', $plan) }}">
                            @csrf
                            <button type="submit" class="glass-btn glass-btn-ghost w-full">{{ __('Switch to Free') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('billing.checkout') }}">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <button type="submit" class="glass-btn glass-btn-primary w-full">
                                {{ $status === \App\Models\Subscription::STATUS_TRIALING ? __('Upgrade now') : __('Choose '.$plan->name) }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-app-layout>
