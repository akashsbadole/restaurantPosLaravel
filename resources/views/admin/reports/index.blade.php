<x-admin-layout :title="__('Reports')">
    <div class="pace-bg">
        <div class="flex flex-col lg:flex-row gap-6">
            <div class="flex-1">
                <h1 class="text-2xl font-bold text-black">{{ __('Reports') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Sales and performance insights for your restaurant') }}</p>
            </div>

            <div class="flex items-end lg:relative">
                <a href="javascript:void(0)"
                   class="glass-btn glass-btn-primary flex items-center gap-2"
                   x-on:click="exportData()">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h2zm0 0h.01M12 17a1 1 0 011 1v2a1 1 0 01-1 1h-2a1 1 0 01-1-1v-2zm0 0h.01M12 10a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h2zm0 0h.01M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>{{ __('Export Data') }}</span>
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200 mt-4">
                {{ session('status') }}
            </div>
        @endif

        @if ($dailySales->isNotEmpty() || $weeklySales->isNotEmpty() || $monthlySales->isNotEmpty())
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3 mt-8">
                <!-- Daily Sales Card -->
                <div class="glass-card glass-card-bordered p-6">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <div class="rounded-full bg-emerald-100 p-3">
                                <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 4v16m8-8H4" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-black" x-text="dailySales.length"></h2>
                            <p class="text-sm text-slate-500">{{ __('Orders today') }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-lg font-medium text-slate-600" x-text="dailySales.length > 0 ? dailySales[0]?.total_paise / 100 : 0"></p>
                    <p class="text-xs text-slate-400">{{ __('Total revenue') }}</p>
                </div>

                <!-- Weekly Sales Card -->
                <div class="glass-card glass-card-bordered p-6">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <div class="rounded-full bg-sky-100 p-3">
                                <svg class="h-5 w-5 text-sky-600" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 4v16m8-8H4" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-black" x-text="weeklySales.length"></h2>
                            <p class="text-sm text-slate-500">{{ __('Orders this week') }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-lg font-medium text-slate-600" x-text="weeklySales.length > 0 ? weeklySales[0]?.total_paise / 100 : 0"></p>
                    <p class="text-xs text-slate-400">{{ __('Total revenue') }}</p>
                </div>

                <!-- Monthly Sales Card -->
                <div class="glass-card glass-card-bordered p-6">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <div class="rounded-full bg-violet-100 p-3">
                                <svg class="h-5 w-5 text-violet-600" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 4v16m8-8H4" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-black" x-text="monthlySales.length"></h2>
                            <p class="text-sm text-slate-500">{{ __('Orders this month') }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-lg font-medium text-slate-600" x-text="monthlySales.length > 0 ? monthlySales[0]?.total_paise / 100 : 0"></p>
                    <p class="text-xs text-slate-400">{{ __('Total revenue') }}</p>
                </div>
            </div>

            <!-- Top Items Section -->
            @if ($topItems->isNotEmpty())
                <div class="mt-8">
                    <h2 class="text-xl font-bold text-black mb-4">{{ __('Top Menu Items') }}</h2>
                    <div class="space-y-3">
                        <template x-for="(item, index) in topItems" :key="index">
                            <div class="flex items-center gap-3 rounded-xl bg-white/70 p-3">
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center font-bold text-sm"
                                     :class="item.total_revenue > 0 ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-200 text-slate-400'">
                                    {{ strtoupper(substr($item->name, 0, 1)) }}
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-slate-700">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->category }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-black" x-text="item.total_revenue"></p>
                                    <p class="text-xs text-slate-500">{{ __('Revenue') }}</p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            @endif

            <!-- Revenue by Category -->
            @if (count($revenueByCategory) > 0)
                <div class="mt-8">
                    <h2 class="text-xl font-bold text-black mb-4">{{ __('Revenue by Category') }}</h2>
                    <div class="space-y-2">
                        <template x-for="(cat, index) in revenueByCategory" :key="index">
                            <div class="flex items-center gap-3 rounded-xl bg-white/70 p-3">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold"
                                     :class="cat.revenue > 0 ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-200 text-slate-400'">
                                    {{ strtoupper(substr(cat.name, 0, 1)) }}
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-slate-700">{{ $cat->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $cat->item_count }} {{ __('items') }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-black" x-text="cat.revenue"></p>
                                    <p class="text-xs text-slate-500">{{ __('Revenue') }}</p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            @endif
        @endif
        </div>
    </div>

    @push('scripts')
    @php
        $top = $topItems->map(fn ($i) => [
            'name' => $i->menuItem?->name ?? '',
            'category' => $i->menuItem?->category?->name ?? '',
            'total_qty' => $i->total_qty,
            'total_revenue' => $i->total_revenue / 100,
        ])->values()->toArray();
    @endphp
    <script>
        function kdsApp() {
            return {
                dailySales: @json($dailySales->map(fn ($o) => $o->total_paise / 100)),
                weeklySales: @json($weeklySales->map(fn ($o) => $o->total_paise / 100)),
                monthlySales: @json($monthlySales->map(fn ($o) => $o->total_paise / 100)),
                topItems: @json($top),
                revenueByCategory: @json($revenueByCategory),
                exportData() {
                    // Trigger export via API or download
                    alert('Export functionality would trigger API download');
                }
            };
        }
    </script>
    @endpush
</x-admin-layout>
