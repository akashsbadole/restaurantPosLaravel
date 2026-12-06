<x-admin-layout :title="__('Kitchen display')">
    <div x-data="kdsApp()" x-init="boot()" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-black">{{ __('Kitchen display') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Live board of pending, preparing and ready orders.') }}</p>
            </div>
            <div class="flex items-center gap-3 text-sm text-slate-500">
                <button type="button" @click="muted = !muted" class="glass-btn glass-btn-blue !py-1.5 text-xs" x-text="muted ? '{{ __('Unmute') }}' : '{{ __('Mute') }}'"></button>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full" :class="live ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                    <span x-text="live ? @js(__('Live')) : @js(__('Paused'))"></span>
                </span>
                <span x-text="'{{ __('Updated') }} ' + updatedLabel"></span>
                <span class="text-xs text-slate-400">{{ __('Auto refresh 2s') }}</span>
                <a href="{{ route('admin.kitchen.index') }}" target="_blank" rel="noopener" class="glass-btn glass-btn-blue !py-1.5 text-xs">{{ __('Open in new window') }}</a>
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

                    <div class="flex-1 space-y-3"
                         @dragover.prevent="dragOverColumn = column.status; $event.dataTransfer.dropEffect = 'move'"
                         @dragleave="dragOverColumn = null"
                         @drop.prevent="onDrop(column.status, $event)"
                         :class="{ 'bg-sky-50 border-2 border-sky-400 rounded-xl': dragOverColumn === column.status }">
                        <template x-for="order in ordersByStatus(column.status)" :key="order.id">
                            <div class="rounded-xl bg-white/70 p-3 ring-1 ring-white/60 border border-slate-200 cursor-grab active:cursor-grabbing transition-colors duration-150 hover:ring-2 hover:ring-sky-300"
                                 draggable="true"
                                 @dragstart="onDragStart($event, order)"
                                 @dragend="draggedOrder = null; clearDragStyles($event)"
                                 @click="if (! justDragged) selectedOrder = order">

                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <div class="font-bold text-black" x-text="order.code"></div>
                                            <a :href="orderUrl(order.id)" target="_blank" rel="noopener" draggable="false"
                                               @click.stop class="text-[10px] font-semibold text-sky-600 hover:underline">{{ __('Open') }}</a>
                                        </div>
                                        <div class="text-xs text-slate-500">
                                            <span x-text="order.type_label"></span>
                                            <template x-if="order.table_number">
                                                <span> · {{ __('Table') }} <span x-text="order.table_number"></span></span>
                                            </template>
                                            <template x-if="order.customer_name">
                                                <span> · <span x-text="order.customer_name"></span></span>
                                            </template>
                                            <span> · <span class="font-semibold" :class="order.is_overdue ? 'text-red-600' : (order.elapsed_seconds >= 480 ? 'text-amber-600' : 'text-slate-400')" x-text="formatElapsed(order)"></span></span>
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
                                                <template x-if="line.notes">
                                                    <span class="text-xs text-slate-400" x-text="'(' + line.notes + ')'"></span>
                                                </template>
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
                                        <span x-text="next.is_cancel ? @js(__('Cancel')) : next.label"></span>
                    </button>
                </form>
            </template>
        </div>
    </div>
</template>

<div x-show="ordersByStatus(column.status).length === 0" class="text-sm text-slate-400 text-center py-8">
    {{ __('No orders.') }}
</div>
</div>
</div>
</template>
</div>
        <div x-show="selectedOrder" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="selectedOrder = null">
            <div class="rounded-2xl bg-white p-6 shadow-xl w-full max-w-md space-y-4 max-h-[80vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold" x-text="selectedOrder?.code"></h2>
                    <button type="button" @click="selectedOrder = null" class="text-slate-500 hover:text-slate-700 text-2xl leading-none">✕</button>
                </div>
                <div class="space-y-2 text-sm text-slate-600">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-slate-700 w-24">{{ __('Type') }}:</span>
                        <span x-text="selectedOrder?.type_label"></span>
                    </div>
                    <template x-if="selectedOrder?.table_number">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-slate-700 w-24">{{ __('Table') }}:</span>
                            <span x-text="selectedOrder?.table_number"></span>
                        </div>
                    </template>
                    <template x-if="selectedOrder?.customer_name">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-slate-700 w-24">{{ __('Customer') }}:</span>
                            <span x-text="selectedOrder?.customer_name"></span>
                        </div>
                    </template>
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-slate-700 w-24">{{ __('Elapsed') }}:</span>
                        <span class="font-semibold" :class="selectedOrder?.is_overdue ? 'text-red-600' : (selectedOrder?.elapsed_seconds >= 480 ? 'text-amber-600' : 'text-slate-400')" x-text="formatElapsed(selectedOrder)"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-slate-700 w-24">{{ __('Status') }}:</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="selectedOrder?.badge_class" x-text="selectedOrder?.status_label"></span>
                    </div>
                </div>
                <div class="border-t pt-4">
                    <h3 class="font-medium text-slate-700 mb-2">{{ __('Items') }}</h3>
                    <ul class="space-y-1 text-sm text-slate-700 max-h-48 overflow-y-auto">
                        <template x-for="(line, i) in (selectedOrder?.items || [])" :key="i">
                            <li class="flex justify-between">
                                <span>
                                    <span class="font-semibold" x-text="line.qty + 'x'"></span>
                                    <span x-text="line.name"></span>
                                </span>
                                <template x-if="line.notes">
                                    <span class="text-xs text-slate-400 ml-2" x-text="'(' + line.notes + ')'"></span>
                                </template>
                            </li>
                        </template>
                    </ul>
                </div>
                <template x-if="selectedOrder?.next_statuses && selectedOrder?.next_statuses.length > 0">
                    <div class="border-t pt-4">
                        <h3 class="font-medium text-slate-700 mb-2">{{ __('Change Status') }}</h3>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="next in selectedOrder.next_statuses" :key="next.value">
                                <form method="POST" :action="statusUrl(selectedOrder.id)">
                                    @csrf
                                    <input type="hidden" name="status" :value="next.value">
                                    <button type="submit"
                                            @click="selectedOrder = null"
                                            :class="next.is_cancel
                                                ? 'glass-btn !py-1.5 text-sm text-red-600 ring-1 ring-red-200 bg-red-50'
                                                : 'glass-btn glass-btn-primary !py-1.5 text-sm'">
                        <span x-text="next.is_cancel ? @js(__('Cancel')) : next.label"></span>
                                    </button>
                                </form>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        function kdsApp() {
            return {
            orders: @json($orders),
            live: true,
            muted: false,
            updatedLabel: '',
            pollTimer: null,
            tickTimer: null,
            prevCount: @json(count($orders)),
            draggedOrder: null,
            selectedOrder: null,
            dragOverColumn: null,
            justDragged: false,
            columns: [
                    { status: 'pending', label: @json(__('Pending')) },
                    { status: 'preparing', label: @json(__('Preparing')) },
                    { status: 'ready', label: @json(__('Ready')) },
                ],

                boot() {
                    this.updatedLabel = new Date().toLocaleTimeString();
                    this.prevCount = this.orders.length;
                    this.refresh();
                    this.pollTimer = setInterval(() => this.refresh(), 2000);
                    this.tickTimer = setInterval(() => {
                        if (this.draggedOrder) return;
                        this.orders = this.orders.map(o => ({...o, elapsed_seconds: (o.elapsed_seconds || 0) + 1}));
                    }, 1000);
                    document.addEventListener('visibilitychange', () => { if (!document.hidden) this.refresh(); });
                },

                formatElapsed(order) {
                    if (!order) return '0:00';
                    const s = order.elapsed_seconds || 0;
                    const m = Math.floor(s / 60);
                    const r = s % 60;
                    return m + ':' + (r < 10 ? '0' : '') + r;
                },

                beep() {
                    if (this.muted) return;
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.connect(gain); gain.connect(ctx.destination);
                        osc.frequency.value = 880;
                        gain.gain.value = 0.15;
                        osc.start();
                        osc.stop(ctx.currentTime + 0.18);
                    } catch (e) {}
                },

                onDragStart(event, order) {
                    this.draggedOrder = order;
                    event.dataTransfer.effectAllowed = 'move';
                    event.target.classList.add('opacity-50', 'ring-2', 'ring-sky-400');
                },

                clearDragStyles(event) {
                    if (event && event.target) {
                        event.target.classList.remove('opacity-50', 'ring-2', 'ring-sky-400');
                    }
                },

                async onDrop(status, event) {
                    if (event) event.preventDefault();
                    if (!this.draggedOrder) return;

                    this.justDragged = true;
                    setTimeout(() => { this.justDragged = false; }, 150);

                    const order = this.draggedOrder;
                    this.draggedOrder = null;
                    this.dragOverColumn = null;

                    if (order.status === status) return;

                    const token = @json(csrf_token());
                    try {
                        const response = await fetch(this.statusUrl(order.id), {
                            method: 'POST',
                            headers: { 
                                'Content-Type': 'application/x-www-form-urlencoded', 
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: 'status=' + encodeURIComponent(status) + '&_token=' + encodeURIComponent(token),
                        });

                        if (!response.ok) {
                            const error = await response.json().catch(() => ({ message: 'Failed to update status' }));
                            this.showError(error.message || __('Failed to update order status'));
                            return;
                        }

                        await this.refresh();
                    } catch (error) {
                        this.showError(__('Network error. Please try again.'));
                    }
                },

                showError(message) {
                    if (window.api) {
                        window.api.notify('error', message);
                    } else {
                        alert(message);
                    }
                },

                ordersByStatus(status) {
                    return this.orders.filter((order) => order.status === status);
                },

                statusUrl(orderId) {
                    return @json(route('admin.orders.status', ['orderId' => '__ID__'])).replace('__ID__', orderId);
                },

                orderUrl(orderId) {
                    return @json(route('admin.orders.show', ['orderId' => '__ID__'])).replace('__ID__', orderId);
                },

                async refresh() {
                    if (this.draggedOrder) return;
                    try {
                        const response = await fetch(@json(route('admin.kitchen.orders')), {
                            headers: { 'Accept': 'application/json' },
                            cache: 'no-store',
                        });
                        if (!response.ok) throw new Error('bad status');
                        const data = await response.json();
                        const newCount = (data.orders || []).length;
                        if (newCount > this.prevCount) this.beep();
                        this.prevCount = newCount;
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


