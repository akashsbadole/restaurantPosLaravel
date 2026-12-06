<x-admin-layout :title="__('Order :code', ['code' => $order->code])">
    <div class="space-y-6" x-data="{ submit(e, url) { api.post(url, new FormData(e.target)).then(() => location.reload()).catch(() => {}); } }">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.orders.index') }}" class="glass-btn glass-btn-blue text-sm">{{ __('Back to orders') }}</a>
                <a href="{{ route('admin.kitchen.index') }}" class="glass-btn glass-btn-blue text-sm">{{ __('Kitchen') }}</a>
                <a href="{{ route('admin.pos.index') }}" class="glass-btn glass-btn-blue text-sm">{{ __('New POS order') }}</a>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($nextStatuses as $next)
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex items-center gap-2"
                          @submit.prevent="submit($event, '{{ route('admin.orders.status', $order) }}')">
                        @csrf
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        @if ($next === \App\Enums\OrderStatus::Cancelled)
                            <input name="cancelled_reason" maxlength="255" placeholder="{{ __('Cancel reason (optional)') }}" class="border-slate-200 text-xs px-2 py-1.5" />
                        @endif
                        <button type="submit" class="glass-btn glass-btn-primary !py-1.5 text-xs border border-slate-200 p-2">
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
                    @if ($order->waiter?->name) · {{ __('Waiter') }}: {{ $order->waiter->name }} @endif
                    @if ($order->customer_name) · {{ $order->customer_name }} @endif
                    @if ($order->branch) · {{ $order->branch->name }} @endif
                </p>
                <p class="mt-0.5 text-xs text-slate-400">
                    {{ __('Placed :time by :user', [
                        'time' => $order->created_at->format('d M Y, H:i'),
                        'user' => $order->creator?->name ?? __('system'),
                    ]) }}
                </p>
                @if($order->cancelled_reason)
                    <p class="mt-2 text-xs text-red-600">{{ __('Cancelled reason:') }} {{ $order->cancelled_reason }}</p>
                @endif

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
                                    @if ($item->modifiers->isNotEmpty())
                                        <div class="text-xs text-slate-500">{{ $item->modifiers->pluck('name')->implode(', ') }}</div>
                                    @endif
                                    @if ($item->notes)
                                        <div class="text-xs text-slate-400">{{ $item->notes }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-end text-slate-600">{{ $item->qty }}</td>
                                <td class="px-3 py-3 text-end text-slate-600">{{ number_format($item->unit_price_paise / 100, 2) }}</td>
                                <td class="px-3 py-3 text-end font-semibold text-slate-700">{{ number_format($item->line_total_paise / 100, 2) }}</td>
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

            <div class="space-y-4">
                <div class="glass-card h-fit p-6">
                    <h3 class="font-bold text-black">{{ __('Summary') }}</h3>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between text-slate-500"><dt>{{ __('Subtotal') }}</dt><dd>{{ number_format($order->subtotal_paise / 100, 2) }}</dd></div>
                        <div class="flex justify-between text-slate-500"><dt>{{ __('Discount') }}</dt><dd>-{{ number_format($order->discount_paise / 100, 2) }}</dd></div>
                        <div class="flex justify-between text-slate-500"><dt>{{ __('Tax') }}</dt><dd>{{ number_format($order->tax_paise / 100, 2) }}</dd></div>
                        <div class="flex justify-between border-t border-white/40 pt-2 text-base font-bold text-black"><dt>{{ __('Total') }}</dt><dd>{{ number_format($order->total_paise / 100, 2) }} {{ $order->restaurant->currency }}</dd></div>
                        <div class="flex justify-between text-slate-500"><dt>{{ __('Payment') }}</dt><dd>{{ strtoupper($order->payment_method ?? '-') }} / {{ strtoupper($order->payment_status ?? 'unpaid') }}</dd></div>
                        <div class="flex justify-between text-slate-500"><dt>{{ __('Paid') }}</dt><dd>{{ number_format(($order->paid_paise ?? 0) / 100, 2) }}</dd></div>
                        <div class="flex justify-between {{ ($order->due_paise ?? 0) > 0 ? 'text-amber-600 font-semibold' : 'text-emerald-600' }}"><dt>{{ __('Due') }}</dt><dd>{{ number_format(($order->due_paise ?? 0) / 100, 2) }}</dd></div>
                        @if ($order->payments->isNotEmpty())
                            <div class="mt-2 border-t border-white/40 pt-2">
                                <div class="text-xs font-semibold text-slate-500">{{ __('Payments') }}</div>
                                @foreach ($order->payments as $payment)
                                    <div class="flex justify-between text-xs text-slate-500"><span>{{ strtoupper($payment->method) }}</span><span>{{ number_format($payment->amount_paise / 100, 2) }}</span></div>
                                @endforeach
                            </div>
                        @endif
                        @if(($order->refund_paise ?? 0) > 0)
                            <div class="flex justify-between text-red-600"><dt>{{ __('Refunded') }}</dt><dd>{{ number_format($order->refund_paise/100,2) }}</dd></div>
                            @if($order->refund_reason)<div class="text-xs text-slate-500">{{ __('Reason:') }} {{ $order->refund_reason }}</div>@endif
                        @endif
                        @if($order->discount_reason)
                            <div class="text-xs text-slate-500">{{ __('Discount reason:') }} {{ $order->discount_reason }}</div>
                        @endif
                    </dl>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('admin.orders.receipt', $order) }}" class="glass-btn glass-btn-blue text-xs">{{ __('Receipt') }}</a>
                        <a href="{{ route('admin.orders.receipt.pdf', $order) }}" class="glass-btn glass-btn-blue text-xs">{{ __('PDF') }}</a>
                    </div>
                </div>

                @if ($order->status === \App\Enums\OrderStatus::Pending && $canManage)
                    <div class="glass-card p-6">
                        <h3 class="font-bold text-black">{{ __('Edit order items') }}</h3>
                        <form method="POST" action="{{ route('admin.orders.items', $order) }}" class="mt-3 space-y-3"
                              @submit.prevent="submit($event, '{{ route('admin.orders.items', $order) }}')">
                            @csrf
                            @foreach ($order->items as $i => $item)
                                <div class="flex items-center gap-2">
                                    <input type="hidden" name="items[{{ $i }}][menu_item_id]" value="{{ $item->menu_item_id }}" />
                                    <span class="flex-1 text-sm text-slate-700">{{ $item->name }}</span>
                                    <input type="number" name="items[{{ $i }}][qty]" min="1" max="999" value="{{ $item->qty }}" class="w-16 rounded-lg border-slate-200 text-sm" />
                                </div>
                            @endforeach
                            <div class="flex items-center gap-2">
                                <select name="items[{{ count($order->items) }}][menu_item_id]" class="flex-1 rounded-lg border-slate-200 text-sm">
                                    <option value="">{{ __('Add item (optional)') }}</option>
                                    @foreach ($menuItems as $mi)
                                        <option value="{{ $mi->id }}">{{ $mi->name }} — {{ number_format($mi->price_paise / 100, 2) }}</option>
                                    @endforeach
                                </select>
                                <input type="number" name="items[{{ count($order->items) }}][qty]" min="0" max="999" value="0" class="w-16 rounded-lg border-slate-200 text-sm" />
                            </div>
                            <button class="glass-btn glass-btn-primary w-full justify-center">{{ __('Save items') }}</button>
                        </form>
                        <p class="mt-2 text-xs text-slate-500">{{ __('Leave the add-item row empty to skip. Stock is adjusted automatically.') }}</p>
                    </div>
                @endif
                @if (($order->due_paise ?? 0) > 0 && $canManage)
                    <div class="glass-card p-6">
                        <h3 class="font-bold text-black">{{ __('Collect due payment') }}</h3>
                        <form method="POST" action="{{ route('admin.orders.settle', $order) }}" class="mt-3 space-y-3"
                              @submit.prevent="submit($event, '{{ route('admin.orders.settle', $order) }}')">
                            @csrf
                            <div>
                                <x-input-label for="settle_method" :value="__('Method')" />
                                <select id="settle_method" name="payment_method" class="mt-1 block w-full rounded-xl border-slate-200 text-sm">
                                    <option value="cash">Cash</option>
                                    <option value="upi">UPI</option>
                                    <option value="card">Card</option>
                                </select>
                            </div>
                            <div>
                                <x-input-label for="amount_paise" :value="__('Amount (paise)')" />
                                <x-text-input id="amount_paise" name="amount_paise" type="number" min="1" :max="$order->due_paise" :value="$order->due_paise" class="mt-1 block w-full" />
                                <p class="mt-1 text-xs text-slate-500">{{ __('Default is full due: :amt', ['amt' => number_format($order->due_paise/100,2)]) }}</p>
                            </div>
                            <button class="glass-btn glass-btn-primary w-full justify-center">{{ __('Record payment') }}</button>
                        </form>
                    </div>
                </div>
                @endif

                @if ($canManage && ! $order->isTerminal())
                    <div class="glass-card p-6">
                        <h3 class="font-bold text-black">{{ __('Split bill') }}</h3>
                        <form method="POST" action="{{ route('admin.orders.assign-split', $order) }}" class="mt-3 space-y-2"
                              @submit.prevent="submit($event, '{{ route('admin.orders.assign-split', $order) }}')">
                            @csrf
                            @foreach ($order->items as $i => $item)
                                <div class="flex items-center gap-2">
                                    <input type="hidden" name="labels[{{ $i }}][item_id]" value="{{ $item->id }}">
                                    <span class="flex-1 text-sm text-slate-700">{{ $item->qty }} × {{ $item->name }}</span>
                                    <input name="labels[{{ $i }}][guest_label]" maxlength="60" value="{{ $item->guest_label }}" placeholder="{{ __('Guest A') }}" class="w-28 rounded-lg border-slate-200 text-sm" />
                                </div>
                            @endforeach
                            <button class="glass-btn glass-btn-blue w-full justify-center">{{ __('Save labels') }}</button>
                        </form>

                        @php($guestLabels = $order->items->pluck('guest_label')->filter()->unique())
                        @if ($guestLabels->isNotEmpty() && ($order->due_paise ?? 0) > 0)
                            <div class="mt-3 space-y-2">
                                <div class="text-xs font-semibold text-slate-500">{{ __('Settle per guest') }}</div>
                                @foreach ($guestLabels as $label)
                                    <form method="POST" action="{{ route('admin.orders.settle-split', $order) }}" class="flex items-center gap-2"
                                          @submit.prevent="submit($event, '{{ route('admin.orders.settle-split', $order) }}')">
                                        @csrf
                                        <input type="hidden" name="guest_label" value="{{ $label }}">
                                        <span class="flex-1 text-sm text-slate-700">{{ $label }}</span>
                                        <select name="payment_method" class="rounded-lg border-slate-200 px-2 py-1.5 text-xs">
                                            <option value="cash">{{ __('Cash') }}</option>
                                            <option value="upi">{{ __('UPI') }}</option>
                                            <option value="card">{{ __('Card') }}</option>
                                        </select>
                                        <button class="glass-btn glass-btn-primary !py-1.5 text-xs">{{ __('Settle') }}</button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if (($order->paid_paise ?? 0) > 0 && $canManage)
                    <div class="glass-card p-6">
                        <h3 class="font-bold text-black">{{ __('Refund / adjustment') }}</h3>
                        <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="mt-3 space-y-3"
                              @submit.prevent="if (confirm('{{ __('Record refund for this order?') }}')) submit($event, '{{ route('admin.orders.refund', $order) }}')">
                            @csrf
                            <div>
                                <x-input-label for="refund_paise" :value="__('Refund amount (paise)')" />
                                <x-text-input id="refund_paise" name="refund_paise" type="number" min="1" :max="$order->paid_paise" :value="$order->paid_paise" class="mt-1 block w-full" />
                            </div>
                            <div>
                                <x-input-label for="refund_reason" :value="__('Reason')" />
                                <x-text-input id="refund_reason" name="refund_reason" maxlength="255" class="mt-1 block w-full" placeholder="{{ __('e.g. wrong order / customer complaint') }}" />
                            </div>
                            <label class="flex items-start gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="restock" value="1" class="mt-1 rounded border-slate-300" />
                                <span>{{ __('Restock items (only applies on the first refund)') }}</span>
                            </label>
                            <button class="glass-btn w-full justify-center border border-red-200 bg-red-50 text-red-700">{{ __('Record refund') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-admin-layout>
