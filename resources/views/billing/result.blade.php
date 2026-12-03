<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-800">{{ __('Payment result') }}</h1>
    </x-slot>

    <div class="glass-card mx-auto max-w-md p-8 text-center">
        @if ($success)
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100">
                <svg class="h-7 w-7 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h2 class="mt-4 text-xl font-bold text-slate-800">{{ __('Payment successful!') }}</h2>
            <p class="mt-2 text-sm text-slate-500">
                {{ __('Your :plan plan is now active until :date.', ['plan' => $plan?->name, 'date' => optional($payment->subscription?->current_period_ends_at)->format('d M Y') ?? '—']) }}
            </p>
        @else
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-100">
                <svg class="h-7 w-7 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <h2 class="mt-4 text-xl font-bold text-slate-800">{{ __('Payment failed') }}</h2>
            <p class="mt-2 text-sm text-slate-500">{{ __('No charge was made. Please try again.') }}</p>
        @endif

        <a href="{{ route('admin.dashboard') }}" class="glass-btn glass-btn-primary mt-6 w-full">
            {{ __('Go to dashboard') }}
        </a>
        <a href="{{ route('billing.plans') }}" class="mt-3 inline-block text-sm text-slate-500 underline">
            {{ __('Back to plans') }}
        </a>
    </div>
</x-app-layout>
