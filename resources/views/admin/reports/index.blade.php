<x-admin-layout :title="__('Reports')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-black">{{ __('Reports') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Sales, payments, tax and dues for your restaurant') }}</p>
            </div>
            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="block text-xs text-slate-500 mb-1">{{ __('From') }}</label>
                    <input type="date" name="from" value="{{ $from }}" class="rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">{{ __('To') }}</label>
                    <input type="date" name="to" value="{{ $to }}" class="rounded-xl border-slate-200 text-sm">
                </div>
                <button class="glass-btn glass-btn-primary">{{ __('Apply') }}</button>
                <a href="{{ route('admin.reports.export', ['from'=>$from,'to'=>$to]) }}" class="glass-btn glass-btn-blue">{{ __('Export CSV') }}</a>
                <a href="{{ route('admin.reports.gstr', ['from'=>$from,'to'=>$to]) }}" class="glass-btn glass-btn-blue">{{ __('GSTR-1 CSV') }}</a>
            </form>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4 border border-slate-200">
            <div class="glass-card p-5"><div class="text-xs uppercase tracking-wide text-slate-400">{{ __('Gross sales') }}</div><div class="mt-2 text-2xl font-extrabold">{{ number_format($summary['gross_sales']/100,2) }} {{ $restaurant->currency }}</div><div class="text-xs text-slate-500 mt-1">{{ $summary['orders'] }} {{ __('orders') }}, {{ $summary['cancelled'] }} {{ __('cancelled') }}</div></div>
            <div class="glass-card p-5"><div class="text-xs uppercase tracking-wide text-slate-400">{{ __('Collected') }}</div><div class="mt-2 text-2xl font-extrabold text-emerald-700">{{ number_format($summary['collected']/100,2) }} {{ $restaurant->currency }}</div><div class="text-xs text-slate-500 mt-1">{{ __('Cash') }} {{ number_format($summary['cash']/100,2) }} · {{ __('UPI') }} {{ number_format($summary['upi']/100,2) }} · {{ __('Card') }} {{ number_format($summary['card']/100,2) }}</div></div>
            <div class="glass-card p-5"><div class="text-xs uppercase tracking-wide text-slate-400">{{ __('Due / Udhaar') }}</div><div class="mt-2 text-2xl font-extrabold text-amber-700">{{ number_format($summary['due']/100,2) }} {{ $restaurant->currency }}</div><div class="text-xs text-slate-500 mt-1">{{ __('Avg ticket') }} {{ number_format($summary['avg_ticket']/100,2) }}</div></div>
            <div class="glass-card p-5"><div class="text-xs uppercase tracking-wide text-slate-400">{{ __('Net profit (simple)') }}</div><div class="mt-2 text-2xl font-extrabold {{ $summary['profit'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ number_format($summary['profit']/100,2) }} {{ $restaurant->currency }}</div><div class="text-xs text-slate-500 mt-1">{{ __('Expenses') }} {{ number_format($summary['expenses']/100,2) }} · {{ __('Purchases') }} {{ number_format($summary['purchases']/100,2) }}</div></div>
        </div>
        <div class="glass-card p-4 text-sm text-slate-600">
            {{ __('Tax') }}: <span class="font-semibold">{{ number_format($summary['tax']/100,2) }}</span> ·
            {{ __('Discount') }}: <span class="font-semibold">{{ number_format($summary['discounts']/100,2) }}</span> ·
            {{ __('Refunds') }}: <span class="font-semibold">{{ number_format($summary['refunds']/100,2) }}</span>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="glass-card p-5 border border-slate-200">
                <h2 class="font-bold text-black mb-4">{{ __('Top items') }}</h2>
                <div class="space-y-2">
                    @forelse($topItems as $item)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-white/60 p-3 text-sm">
                            <div>
                                <div class="font-medium text-slate-700">{{ $item->name }}</div>
                                <div class="text-xs text-slate-500">{{ $item->total_qty }} {{ __('sold') }}</div>
                            </div>
                            <div class="font-semibold">{{ number_format($item->total_revenue/100,2) }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">{{ __('No sales in this period.') }}</p>
                    @endforelse
                </div>
            </div>
            <div class="glass-card p-5 border border-slate-200 rounded-xl">
                <h2 class="font-bold text-black mb-4">{{ __('Category revenue') }}</h2>
                <div class="space-y-2">
                    @forelse($categoryRevenue as $cat)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-white/60 p-3 text-sm">
                            <div class="font-medium text-slate-700">{{ $cat['name'] }}</div>
                            <div class="font-semibold">{{ number_format($cat['revenue']/100,2) }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">{{ __('No category sales in this period.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="glass-card p-5 border border-slate-200">
                <h2 class="font-bold text-black mb-4">{{ __('Sales by hour') }}</h2>
                <div class="space-y-1">
                    @foreach ($heatmap as $hour => $count)
                        @php($max = max($heatmap) ?: 1)
                        <div class="flex items-center gap-2 text-xs">
                            <span class="w-10 text-slate-400">{{ sprintf('%02d:00', $hour) }}</span>
                            <div class="h-3 flex-1 rounded bg-slate-100">
                                <div class="h-3 rounded bg-blue-500" style="width: {{ round($count / $max * 100) }}%"></div>
                            </div>
                            <span class="w-8 text-end text-slate-500">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="glass-card p-5 border border-slate-200">
                <h2 class="font-bold text-black mb-4">{{ __('Staff performance') }}</h2>
                <div class="space-y-2">
                    @forelse($staffPerformance as $row)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-white/60 p-3 text-sm">
                            <div class="font-medium text-slate-700">{{ $row['name'] }}</div>
                            <div class="font-semibold">{{ number_format($row['revenue']/100,2) }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">{{ __('No staff sales in this period.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="glass-card p-5 overflow-x-auto">
            <h2 class="font-bold text-black mb-4">{{ __('Recent orders in period') }}</h2>
            <table class="glass-table w-full min-w-[760px] text-sm border border-slate-200 rounded-xl">
                <thead><tr><th class="px-3 py-2 text-start">{{ __('Order') }}</th><th class="px-3 py-2 text-start">{{ __('Status') }}</th><th class="px-3 py-2 text-start">{{ __('Payment') }}</th><th class="px-3 py-2 text-end">{{ __('Total') }}</th><th class="px-3 py-2 text-end">{{ __('Paid') }}</th><th class="px-3 py-2 text-end">{{ __('Due') }}</th><th class="px-3 py-2 text-end">{{ __('Time') }}</th></tr></thead>
                <tbody>
                    @forelse($recentOrders as $o)
                        <tr>
                            <td class="px-3 py-2"><a class="text-brand-600 font-semibold hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->code }}</a></td>
                            <td class="px-3 py-2">{{ ucfirst($o->status?->value ?? $o->status) }}</td>
                            <td class="px-3 py-2">{{ strtoupper($o->payment_method ?? '-') }} / {{ strtoupper($o->payment_status ?? 'unpaid') }}</td>
                            <td class="px-3 py-2 text-end">{{ number_format($o->total_paise/100,2) }}</td>
                            <td class="px-3 py-2 text-end">{{ number_format(($o->paid_paise ?? 0)/100,2) }}</td>
                            <td class="px-3 py-2 text-end {{ ($o->due_paise ?? 0) > 0 ? 'text-amber-600 font-semibold' : '' }}">{{ number_format(($o->due_paise ?? 0)/100,2) }}</td>
                            <td class="px-3 py-2 text-end text-slate-500">{{ $o->created_at?->format('d M H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-slate-400">{{ __('No orders in this period.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
