<x-admin-layout :title="__('Order :code', ['code' => $order->code])">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.orders.index') }}" class="glass-btn glass-btn-blue text-sm">← {{ __('Back to orders') }}</a>

            <div class="flex flex-wrap gap-2">
                @foreach ($nextStatuses as $next)
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        <button type="submit" @class(['glass-btn !py-1.5 text-xs', 'glass-btn-primary' => $next !== \App\Enums\OrderStatus::Cancelled])>
                            @if ($next === \App\Enums\OrderStatus::Cancelled)
                                {{ __('Cancel order') }}
                            @else
                                {{ __('Move to :status', ['status' => $next->label()]) }}
                            @endif
                        </button>
                    </form>
                @endforeach
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
            <div class="glass-card p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="text-xl font-bold text-black">{{ $order->code }}</h2>
                    <span @class(['rounded-full px-3 py-1 text-xs font-semibold', $order->status->badgeClass()])>
                        {{ $order->status->label() }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $order->type->label() }}
                    @if ($order->table_number) · {{ __('Table') }} {{ $order->table_number }} @endif
                    @if ($order->customer_name) · {{ $order->customer_name }} @endif
                    @if ($order->branch) · {{ $order->branch->name }} @endif
                </p>
                <p class="mt-0.5 text-xs text-slate-400">
                    {{ __('Placed :time by :user', [
                        'time' => $order->created_at->format('d M Y, H:i'),
                        'user' => $order->creator?->name ?? __('system'),
                    ]) }}
                </p>

                <table class="glass-table mt-5 w-full text-sm border border-blue-500 rounded-md">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-start">{{ __('Item') }}</th>
                            <th class="px-3 py-2 text-end">{{ __('Qty') }}</th>
                            <th class="px-3 py-2 text-end">{{ __('Price') }}</th>
                            <th class="px-3 py-2 text-end">{{ __('Line total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-3 py-3">
                                    <div class="font-medium text-slate-700">{{ $item->name }}</div>
                                    @if ($item->notes)
                                        <div class="text-xs text-slate-400">{{ $item->notes }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-end text-slate-600">{{ $item->qty }}</td>
                                <td class="px-3 py-3 text-end text-slate-600">{{ number_format($item->unit_price_paise / 100, 0) }}</td>
                                <td class="px-3 py-3 text-end font-semibold text-slate-700">{{ number_format($item->line_total_paise / 100, 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($order->notes)
                    <div class="mt-4 rounded-xl bg-white/50 p-3 text-sm text-slate-600 ring-1 ring-white/40">
                        <span class="font-semibold">{{ __('Notes:') }}</span> {{ $order->notes }}
                    </div>
                @endif
            </div>

            <div class="glass-card h-fit p-6">
                <h3 class="font-bold text-black">{{ __('Summary') }}</h3>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-500">
                        <dt>{{ __('Subtotal') }}</dt>
                        <dd>{{ number_format($order->subtotal_paise / 100, 0) }}</dd>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <dt>{{ __('Discount') }}</dt>
                        <dd>−{{ number_format($order->discount_paise / 100, 0) }}</dd>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <dt>{{ __('Tax') }}</dt>
                        <dd>{{ number_format($order->tax_paise / 100, 0) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-white/40 pt-2 text-base font-bold text-black">
                        <dt>{{ __('Total') }}</dt>
                        <dd>{{ number_format($order->total_paise / 100, 0) }} {{ $order->restaurant->currency }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-admin-layout>
