<x-admin-layout :title="__('Inventory')">
    <div class="pace-bg">
        <div class="flex flex-col lg:flex-row gap-6">
            <div class="flex-1">
                <h1 class="text-2xl font-bold text-black">{{ __('Inventory') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Manage stock levels for menu items') }}</p>
            </div>

            <div class="flex items-end lg:relative">
                <a href="javascript:void(0)"
                   class="glass-btn glass-btn-primary flex items-center gap-2"
                   x-on:click="openModal()">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 4v16m8-8H4" />
                    </svg>
                    <span>{{ __('Add stock') }}</span>
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200 mt-4">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 mt-6">
            <template x-for="item in menuItems" :key="item.id">
                <div class="glass-card glass-card-bordered p-4">
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="font-bold text-black" x-text="item.name"></h2>
                                <p class="text-xs text-slate-500" x-text="item.category || ''"></p>
                            </div>
                            <span class="rounded-full px-2 py-1 text-[10px] font-semibold"
                                  :class="item.inventory?.badgeClass ?? 'bg-red-100 text-red-700'"
                                  x-text="item.inventory?.statusLabel || '{{ \App\Enums\InventoryStatus::OutOfStock->label() }}'">
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div>
                                <label class="block text-[10px] font-medium text-slate-500 mb-1">
                                    {{ __('Stock') }}
                                </label>
                                <p class="font-semibold" x-text="item.inventory?.quantity ?? 0"></p>
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-slate-500 mb-1">
                                    {{ __('Reorder point') }}
                                </label>
                                <p class="font-semibold" x-text="item.inventory?.reorder_point ?? 0"></p>
                            </div>
                            <template x-if="item.inventory">
                                <div>
                                    <label class="block text-[10px] font-medium text-slate-500 mb-1">
                                        {{ __('Max stock') }}
                                    </label>
                                    <p class="font-semibold" x-text="item.inventory?.max_stock ?? 9999"></p>
                                </div>
                            </template>
                        </div>

                        <template x-if="item.inventory">
                            <button @click="editInventory(item)"
                                    class="glass-btn glass-btn-blue !py-1 text-[10px] w-full mt-2">
                                {{ __('Edit stock') }}
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="menuItems.every(i => ! i.inventory)">
                <div class="col-span-2 col-span-3 col-span-4 glass-card glass-card-bordered p-4">
                    <p class="text-sm text-slate-500">{{ __('No items have inventory tracking enabled yet.') }}</p>
                </div>
            </template>
        </div>
    </div>

    @push('scripts')
    @php
        $itemsPayload = $menuItems->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'category' => $item->category?->name ?? '',
            'inventory' => $item->inventory ? [
                'quantity' => $item->inventory->quantity,
                'reorder_point' => $item->inventory->reorder_point,
                'max_stock' => $item->inventory->max_stock,
                'status' => $item->inventory->status->value,
                'statusLabel' => $item->inventory->status->label(),
                'badgeClass' => $item->inventory->status->badgeClass(),
            ] : null,
        ])->values()->toArray();
    @endphp
    <script>
        function kdsApp() {
            return {
                menuItems: @json($itemsPayload),
            };
        }
    </script>
    @endpush
</x-admin-layout>
