<x-admin-layout :title="__('Floor plan')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-3 text-xs text-slate-500">
                <span class="inline-flex items-center gap-1"><span class="h-3 w-3 rounded bg-emerald-400"></span>{{ __('Free') }}</span>
                <span class="inline-flex items-center gap-1"><span class="h-3 w-3 rounded bg-amber-400"></span>{{ __('Occupied') }}</span>
                <span class="inline-flex items-center gap-1"><span class="h-3 w-3 rounded bg-indigo-400"></span>{{ __('Reserved') }}</span>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.tables.index') }}" class="glass-btn glass-btn-blue text-xs">{{ __('Manage tables') }}</a>
                <a href="{{ route('admin.reservations.index') }}" class="glass-btn glass-btn-blue text-xs">{{ __('Reservations') }}</a>
                <a href="{{ route('admin.pos.index') }}" class="glass-btn glass-btn-primary text-xs">{{ __('New order') }}</a>
            </div>
        </div>

        @if ($tables->isEmpty())
            <div class="glass-card p-8 text-center text-slate-400">{{ __('No tables yet. Add tables to see the floor.') }}</div>
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                @foreach ($tables as $table)
                    @php($status = $table->availability)
                    <div class="glass-card p-4">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-black">{{ $table->name }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $status === 'occupied' ? 'bg-amber-100 text-amber-700' : ($status === 'reserved' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700') }}">{{ ucfirst($status) }}</span>
                        </div>
                        <div class="mt-2 text-xs text-slate-500">
                            @if ($table->area) {{ $table->area }} @endif
                            @if ($table->seats) · {{ $table->seats }} {{ __('seats') }} @endif
                        </div>
                        @if ($table->waiter)
                            <div class="mt-1 text-[11px] text-slate-400">{{ __('Waiter') }}: {{ $table->waiter->name }}</div>
                        @endif
                        @if ($table->current_order)
                            <a href="{{ route('admin.orders.show', $table->current_order) }}" class="mt-2 inline-block text-[11px] font-semibold text-blue-600 hover:underline">{{ $table->current_order->code }}</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-admin-layout>