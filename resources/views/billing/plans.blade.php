<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-black">{{ __('Plan & billing') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Single plan: ₹255/month. All features included. No platform fees, no hidden charges.') }}</p>
            </div>
            @if ($status === \App\Models\Subscription::STATUS_TRIALING && $trialDaysLeft !== null)
                <span class="rounded-full bg-brand-100 px-3 py-1 text-sm font-semibold text-brand-700">{{ __('Trial: :days days left', ['days' => $trialDaysLeft]) }}</span>
            @elseif ($currentPlan !== null)
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-700">{{ __('Current plan: :plan', ['plan' => $currentPlan->name]) }}</span>
            @endif
        </div>
    </x-slot>

    @if (session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($plans as $plan)
            @php $isCurrent = $currentPlan?->id === $plan->id; @endphp
            <div @class(['glass-card relative flex flex-col p-6', 'ring-2 ring-brand-500' => $isCurrent])>
                <span class="absolute -top-3 end-4 rounded-full bg-brand-600 px-3 py-0.5 text-xs font-bold text-black shadow-lg shadow-brand-600/40">{{ __('All Features') }}</span>
                <h2 class="text-xl font-bold text-black">{{ $plan->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $plan->description }}</p>
                <div class="mt-4 text-3xl font-extrabold text-slate-900">?{{ number_format($plan->price_paise / 100, 0) }} <span class="text-base font-semibold text-slate-500">{{ $plan->currency }}/{{ __($plan->interval) }}</span></div>
                <p class="mt-2 text-sm text-emerald-700 font-medium">{{ __('No platform fees ? No hidden charges') }}</p>
                <ul class="mt-5 flex-1 space-y-2 text-sm text-slate-600">
                    <li class="flex items-center gap-2"><svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>{{ __('Single restaurant / single store') }}</li>
                    <li class="flex items-center gap-2"><svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>{{ __('Unlimited staff members') }}</li>
                    <li class="flex items-center gap-2"><svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>{{ __('Unlimited menu items') }}</li>
                    @foreach ([__('POS billing, receipts & PDF receipts'), __('Menu, categories, orders & status flow'), __('Kitchen display & ticket flow'), __('Inventory, stock movements & low-stock tracking'), __('QR menu, table QR codes & guest ordering'), __('Reports & sales insights'), __('Staff users, roles & permissions'), __('GST/tax mode, GSTIN, UPI, receipt & WhatsApp settings')] as $f)
                        <li class="flex items-center gap-2"><svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>{{ $f }}</li>
                    @endforeach
                </ul>
                <div class="mt-6">
                    @if ($isCurrent && $status !== \App\Models\Subscription::STATUS_TRIALING)
                        <span class="glass-btn glass-btn-blue w-full cursor-default opacity-70">{{ __('Current plan') }}</span>
                    @else
                        <form method="POST" action="{{ route('billing.checkout') }}">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <button type="submit" class="glass-btn glass-btn-primary w-full">{{ $status === \App\Models\Subscription::STATUS_TRIALING ? __('Activate / Pay now') : __('Choose plan') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
        <div class="glass-card p-6">
            <h2 class="text-xl font-bold text-black">{{ __('Why ₹255 is better value') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Typical market ranges for similar restaurant POS software; actual vendor pricing varies.') }}</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b"><th class="py-2 text-left">Area</th><th class="py-2 text-left text-emerald-700">Appixen</th><th class="py-2 text-left">Typical higher-priced POS</th></tr></thead>
                    <tbody class="text-slate-600">
                        <tr class="border-b"><td class="py-2">Monthly price</td><td class="py-2 text-emerald-700 font-semibold">₹255/month</td><td class="py-2">₹999 - ₹3,000+/month</td></tr>
                        <tr class="border-b"><td class="py-2">Fees</td><td class="py-2 text-emerald-700 font-semibold">No platform/hidden fees</td><td class="py-2">Setup/add-on/support fees common</td></tr>
                        <tr class="border-b"><td class="py-2">Kitchen + inventory</td><td class="py-2 text-emerald-700">Included</td><td class="py-2">Often higher plan/add-on</td></tr>
                        <tr class="border-b"><td class="py-2">QR menu + guest ordering</td><td class="py-2 text-emerald-700">Included</td><td class="py-2">Often add-on</td></tr>
                        <tr class="border-b"><td class="py-2">Reports + staff roles</td><td class="py-2 text-emerald-700">Included</td><td class="py-2">Often higher plan</td></tr>
                        <tr><td class="py-2">GST/UPI/receipt settings</td><td class="py-2 text-emerald-700">Included</td><td class="py-2">Varies by vendor</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-xs text-slate-500">{{ __('Applicable government taxes, if any, may be added as required and shown at checkout/invoice.') }}</p>
        </div>
    </div>
</x-app-layout>
