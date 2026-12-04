<x-admin-layout :title="__('Kitchen display')">
    <div x-data="kdsApp()" x-init="boot()" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-black">{{ __('Kitchen display') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Live board of pending, preparing and ready orders.') }}</p>
            </div>
            <div class="flex items-center gap-3 text-sm text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full" :class="live ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                    <span x-text="live ? @js(__('Live')) : @js(__('Paused'))"></span>
                </span>
                <span x-text="'{{ __('Updated') }} ' + updatedLabel"></span>
                <span class="text-xs text-slate-400">{{ __('Auto refresh 2s') }}</span>
                <button type="button" @click="refresh()" class="glass-btn glass-btn-blue !py-1.5 text-xs">{{ __('Refresh') }}</button>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif

        <div class="grid gap-4 md:grid-cols-3 border border-slate-200 rounded-xl">
            <template x-for="column in columns" :key="column.status">
                <div class="glass-card flex min-h-[24rem] flex-col p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-bold text-slate-700" x-text="column.label"></h2>
                        <span class="rounded-full bg-white/70 px-2.5 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-white/60"
                              x-text="ordersByStatus(column.status).length"></span>
                    </div>

                    <div class="flex-1 space-y-3">
                        <template x-for="order in ordersByStatus(column.status)" :key="order.id">
                            <div class="rounded-xl bg-white/70 p-3 ring-1 ring-white/60">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-black" x-text="order.code"></div>
                                        <div class="text-xs text-slate-500">
                                            <span x-text="order.type_label"></span>
                                            <template x-if="order.table_number">
                                                <span> Ã‚- {{ __('Table') }} <span x-text="order.table_number"></span></span>
                                            </template>
                                            <template x-if="order.customer_name">
                                                <span> Ã‚- <span x-text="order.customer_name"></span></span>
                                            </template>
                                        </div>
                                    </div>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="order.badge_class" x-text="order.status_label"></span>
                                </div>

                                <ul class="mt-2 space-y-1 text-sm text-slate-600">
                                    <template x-for="(line, index) in order.items" :key="index">
                                        <li class="flex justify-between gap-2">
                                            <span>
                                                <span class="font-semibold" x-text="line.qty + 'x'"></span>
                                                <span x-text="line.name"></span>
                                                <span x-if="line.notes" class="text-xs text-slate-400" x-text="'(' + line.notes + ')'"></span>
                                            </span>
                                        </li>
                                    </template>
                                </ul>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <template x-for="next in order.next_statuses" :key="next.value">
                                        <form method="POST" :action="statusUrl(order.id)">
                                            @csrf
                                            <input type="hidden" name="status" :value="next.value">
                                            <button type="submit"
                                                    :class="next.is_cancel
                                                        ? 'glass-btn !py-1 text-[11px] text-red-600 ring-1 ring-red-200 bg-red-50'
                                                        : 'glass-btn glass-btn-primary !py-1 text-[11px]'">
                                                <span x-text="next.is_cancel ? @json(__('Cancel')) : next.label"></span>
                                            </button>
                                        </form>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <p x-show="ordersByStatus(column.status).length === 0" class="text-sm text-slate-400">
                            {{ __('No orders.') }}
                        </p>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        function kdsApp() {
            return {
                orders: @json($orders),
                live: true,
                updatedLabel: '',
                pollTimer: null,
                columns: [
                    { status: 'pending', label: @json(__('Pending')) },
                    { status: 'preparing', label: @json(__('Preparing')) },
                    { status: 'ready', label: @json(__('Ready')) },
                ],

                boot() {
                    this.updatedLabel = new Date().toLocaleTimeString();
                    this.refresh();
                    this.pollTimer = setInterval(() => this.refresh(), 2000);
                    document.addEventListener('visibilitychange', () => { if (!document.hidden) this.refresh(); });
                },

                ordersByStatus(status) {
                    return this.orders.filter((order) => order.status === status);
                },

                statusUrl(orderId) {
                    return @json(route('admin.orders.status', ['orderId' => '__ID__'])).replace('__ID__', orderId);
                },

                async refresh() {
                    try {
                        const response = await fetch(@json(route('admin.kitchen.orders')), {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!response.ok) throw new Error('bad status');
                        const data = await response.json();
                        this.orders = data.orders;
                        this.updatedLabel = new Date().toLocaleTimeString();
                        this.live = true;
                    } catch (error) {
                        this.live = false;
                    }
                },
            };
        }
    </script>
</x-admin-layout>


