<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Track order') }} — {{ $restaurant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <div class="mx-auto max-w-md px-4 py-10">
        <h1 class="text-xl font-bold">{{ $restaurant->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Track your order') }}</p>

        @if (session('status'))
            <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif

        <form method="GET" action="{{ route('online.track', $restaurant) }}" class="mt-4 space-y-2">
            <input name="code" value="{{ $code }}" placeholder="{{ __('Order code') }}" class="w-full rounded-lg border-slate-200 text-sm" required>
            <input name="phone" value="{{ $phone }}" placeholder="{{ __('Phone') }}" class="w-full rounded-lg border-slate-200 text-sm" required>
            <button class="w-full rounded-lg bg-blue-600 py-2 font-semibold text-white">{{ __('Track') }}</button>
        </form>

        @if ($order)
            <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4" id="track-card"
                 data-url="{{ route('online.track', ['restaurant' => $restaurant, 'code' => $code, 'phone' => $phone]) }}">
                <div class="flex items-center justify-between">
                    <span class="font-semibold">{{ $order->code }}</span>
                    <span id="track-status" class="text-sm text-slate-500">{{ $order->status->label() }}</span>
                </div>
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between py-1.5 text-sm">
                            <span>{{ $item->qty }} × {{ $item->name }}@if($item->modifiers->isNotEmpty()) <span class="text-xs text-slate-400">({{ $item->modifiers->pluck('name')->implode(', ') }})</span>@endif</span>
                            <span>₹{{ number_format($item->line_total_paise / 100, 0) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-2 flex justify-between border-t border-slate-200 pt-2 text-sm font-semibold"><span>{{ __('Total') }}</span><span>₹{{ number_format($order->total_paise / 100, 0) }}</span></div>
            </div>
            <script>
                (function () {
                    const card = document.getElementById('track-card');
                    const el = document.getElementById('track-status');
                    const url = card.dataset.url;
                    const terminal = ['served', 'completed', 'cancelled'];
                    let status = @json($order->status->value);
                    if (terminal.includes(status)) return;
                    setInterval(async () => {
                        try {
                            const r = await fetch(url, { headers: { Accept: 'application/json' } });
                            if (!r.ok) return;
                            const d = await r.json();
                            if (d.found && el) { el.textContent = d.status_label; status = d.status; }
                            if (terminal.includes(status)) clearInterval(arguments.callee);
                        } catch (e) {}
                    }, 5000);
                })();
            </script>
        @elseif ($code !== '' && $phone !== '')
            <p class="mt-6 text-sm text-red-600">{{ __('No order found for that code and phone.') }}</p>
        @endif
    </div>
</body>
</html>