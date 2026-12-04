<x-admin-layout :title="__('Orders')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.orders.index') }}"
                   @class(['glass-btn !py-1.5 text-xs', 'glass-btn-primary' => $activeStatus === ''])>
                    {{ __('All') }}
                </a>
                @foreach ($statuses as $statusOption)
                    @unless (in_array($statusOption->value, ['completed', 'cancelled'], true) && $activeStatus === '')
                        <a href="{{ route('admin.orders.index', ['status' => $statusOption->value]) }}"
                           @class(['glass-btn !py-1.5 text-xs', 'glass-btn-primary' => $activeStatus === $statusOption->value])>
                            {{ $statusOption->label() }}
                        </a>
                    @endunless
                @endforeach
            </div>

            <a href="{{ route('admin.pos.index') }}" class="glass-btn glass-btn-primary">{{ __('New order') }}</a>
        </div>

        <div class="glass-card overflow-x-auto p-5">
            <table class="glass-table w-full min-w-[720px] text-sm border border-blue-500 rounded-md">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Order') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Type') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Items') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Total') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Placed') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-600 hover:underline">{{ $order->code }}</a>
                                @if ($order->table_number)
                                    <span class="ml-1 text-xs text-slate-400">· {{ __('Table') }} {{ $order->table_number }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-600">{{ $order->type->label() }}</td>
                            <td class="px-3 py-3">
                                <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', $order->status->badgeClass()])>
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-end text-slate-600">{{ $order->items_count }}</td>
                            <td class="px-3 py-3 text-end font-semibold text-slate-700">{{ number_format($order->total_paise / 100, 0) }}</td>
                            <td class="px-3 py-3 text-end text-slate-500">{{ $order->created_at->format('d M, H:i') }}</td>
                            <td class="px-3 py-3 text-end">
                                <div class="flex justify-end gap-2">
                                    @if ($order->status->transitions() !== [])
                                        <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ $order->status->transitions()[0]->value }}">
                                            <button type="submit" class="text-xs font-semibold text-brand-600 hover:underline">
                                                → {{ $order->status->transitions()[0]->label() }}
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-semibold text-slate-500 hover:underline">{{ __('View') }}</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-slate-400">{{ __('No orders yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-4">{{ $orders->links() }}</div>
        </div>
    </div>
</x-admin-layout>
