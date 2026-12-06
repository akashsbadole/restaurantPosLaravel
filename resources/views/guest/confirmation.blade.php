<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Order placed') }} — {{ $restaurant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="text-slate-900 antialiased" style="background: #ffffff;">
    <div class="mx-auto max-w-md px-4 py-10 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full border border-slate-300">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <h1 class="mt-4 text-xl font-semibold">{{ __('Order placed') }}</h1>
        <p class="mt-2 text-sm text-slate-600">
            {{ __('Thank you, :name! Your order will arrive at table :table.', ['name' => $order->customer_name, 'table' => $table]) }}
        </p>

        <div class="mt-6 rounded border border-slate-200 p-4 text-left">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <span class="text-sm font-semibold">{{ $order->code }}</span>
                <span id="order-status" class="text-sm text-slate-500">{{ $order->status->label() }}</span>
            </div>
            <ul class="mt-2 divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <li class="flex justify-between py-2 text-sm">
                        <span>{{ $item->qty }} × {{ $item->name }}</span>
                        <span>₹{{ number_format($item->line_total_paise / 100, 0) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-2 flex justify-between border-t border-slate-200 pt-2 text-sm font-semibold">
                <span>{{ __('Total') }}</span>
                <span>₹{{ number_format($order->total_paise / 100, 0) }}</span>
            </div>
        </div>

        @if ($restaurant->setting('whatsapp_number'))
            @php
                $waDigits = preg_replace('/[^0-9]/', '', $restaurant->setting('whatsapp_number'));
                $waText = urlencode(__('Order :code at :name — Total ₹:total', ['code' => $order->code, 'name' => $restaurant->name, 'total' => number_format($order->total_paise / 100, 0)]));
            @endphp
            <a href="https://wa.me/{{ $waDigits }}?text={{ $waText }}"
               target="_blank" rel="noopener"
               class="mt-4 inline-block text-sm font-medium text-emerald-700 underline">
                {{ __('Share on WhatsApp') }}
            </a>
        @endif

        <a href="{{ route('guest.order', ['restaurant' => $restaurant, 'table' => $table]) }}"
           class="mt-6 inline-block text-sm font-medium text-slate-700 underline">
            {{ __('Order something else') }}
        </a>
    </div>
    @php
        $statusUrl = route('guest.order.status', ['restaurant' => $restaurant, 'table' => $table, 'order' => $order->id]);
        $initialStatus = $order->status->value;
    @endphp
    <script>
        (function () {
            const url = @json($statusUrl);
            const el = document.getElementById('order-status');
            const terminal = ['served', 'completed', 'cancelled'];
            let status = @json($initialStatus);
            if (terminal.includes(status)) return;
            const timer = setInterval(async () => {
                try {
                    const r = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!r.ok) return;
                    const d = await r.json();
                    if (el) el.textContent = d.status_label;
                    status = d.status;
                    if (terminal.includes(status)) clearInterval(timer);
                } catch (e) {}
            }, 5000);
        })();
    </script>
</body>
</html>
