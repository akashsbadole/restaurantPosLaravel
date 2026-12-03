<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-800">{{ __('Simulate payment (test mode)') }}</h1>
        <p class="text-sm text-slate-500">{{ __('The fake gateway is active — no real money moves.') }}</p>
    </x-slot>

    <div class="glass-card mx-auto max-w-md p-6 text-center">
        <div class="text-sm uppercase tracking-wide text-slate-400">{{ __('Order') }}</div>
        <div class="mt-1 font-mono text-sm text-slate-600">{{ $payment->reference }}</div>

        <div class="mt-4 text-3xl font-extrabold text-slate-900">
            {{ number_format($payment->amount_paise / 100, 0) }} {{ $payment->currency }}
        </div>
        <div class="mt-1 text-sm text-slate-500">{{ $plan?->name }}</div>

        <div class="mt-6 space-y-3">
            <form method="POST" action="{{ route('billing.callback') }}">
                @csrf
                <input type="hidden" name="gateway" value="fake">
                <input type="hidden" name="reference" value="{{ $payment->reference }}">
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="decision" value="success">
                <button type="submit" class="glass-btn glass-btn-primary w-full">{{ __('Simulate successful payment') }}</button>
            </form>

            <form method="POST" action="{{ route('billing.callback') }}">
                @csrf
                <input type="hidden" name="gateway" value="fake">
                <input type="hidden" name="reference" value="{{ $payment->reference }}">
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="decision" value="failed">
                <button type="submit" class="glass-btn glass-btn-ghost w-full">{{ __('Simulate failed payment') }}</button>
            </form>
        </div>

        <a href="{{ route('billing.plans') }}" class="mt-4 inline-block text-sm text-slate-500 underline">{{ __('Cancel') }}</a>
    </div>
</x-app-layout>
