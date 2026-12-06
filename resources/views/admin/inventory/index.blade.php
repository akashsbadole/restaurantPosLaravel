<x-admin-layout :title="__('Inventory')">
    <div class="space-y-6" x-data="{ submit(e, url) { api.post(url, new FormData(e.target)).then(() => location.reload()).catch(() => {}); } }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-black">{{ __('Inventory') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Manage stock levels for menu items. POS sales auto-deduct stock when tracked.') }}</p>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="glass-card overflow-x-auto p-5">
            <table class="glass-table w-full min-w-[900px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Item') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Category') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Qty') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Reorder') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Max') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($menuItems as $item)
                        @php $inv = $item->inventory; @endphp
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-700">{{ $item->name }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $item->category?->name ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', $inv?->status?->badgeClass() ?? 'bg-slate-100 text-slate-600'])>
                                    {{ $inv?->status?->label() ?? __('Not tracked') }}
                                </span>
                            </td>
                            <td class="px-3 py-3" colspan="4">
                                <form method="POST" action="{{ route('admin.inventory.update', $item) }}" class="flex flex-wrap items-center justify-end gap-2"
                                      @submit.prevent="submit($event, '{{ route('admin.inventory.update', $item) }}')">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" name="quantity" min="0" value="{{ $inv?->quantity ?? 0 }}" class="w-24 rounded-lg border-slate-200 text-sm px-2 py-1.5 text-end" />
                                    <input type="number" name="reorder_point" min="0" value="{{ $inv?->reorder_point ?? 0 }}" class="w-24 rounded-lg border-slate-200 text-sm px-2 py-1.5 text-end" />
                                    <input type="number" name="max_stock" min="1" value="{{ $inv?->max_stock ?? 9999 }}" class="w-24 rounded-lg border-slate-200 text-sm px-2 py-1.5 text-end" />
                                    <button class="glass-btn glass-btn-blue !py-1.5 text-xs">{{ __('Save') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-8 text-center text-slate-400">{{ __('No menu items found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
