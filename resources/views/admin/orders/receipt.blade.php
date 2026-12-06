<x-admin-layout :title="__('Receipt :code', ['code' => $order->code])">
    <div class="max-w-6xl mx-auto p-4">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 mb-6 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 mb-6 ring-1 ring-red-200">
                {{ session('error') }}
            </div>
        @endif

        <div class="mb-4 flex flex-wrap gap-2 print:hidden">
            <button type="button" onclick="window.print()" class="glass-btn glass-btn-primary text-sm">{{ __('Print receipt') }}</button>
            <a href="{{ route('admin.orders.receipt.pdf', $order) }}" target="_blank" class="glass-btn glass-btn-blue text-sm">{{ __('Open PDF') }}</a>
            @if($restaurant->setting('whatsapp_number'))
                @php($waText = $restaurant->name . ' - ' . $order->code . ' - ' . __('Total') . ' ' . $order->restaurant->currency . ' ' . number_format($order->total_paise / 100, 2))
                <a href="{{ \App\Support\WhatsApp::link($restaurant->setting('whatsapp_number'), $waText) }}" target="_blank" rel="noopener" class="glass-btn glass-btn-blue text-sm">{{ __('WhatsApp') }}</a>
            @endif
            <a href="{{ route('admin.orders.show', $order) }}" class="glass-btn glass-btn-blue text-sm">{{ __('Back to order') }}</a>
        </div>

        <div class="grid gap-6 md:grid-cols-[1fr_320px] print:block print:space-y-4">

            <div class="grid gap-4 md:grid-cols-2">
                <!-- Restaurant info card -->
                <div class="glass-card p-5 flex items-center">
                    @if($restaurant->logo)
                        <img src="{{ $restaurant->logo }}" alt="{{ $restaurant->name }}" class="h-12 w-auto">
                    @else
                        <div class="h-12 w-20 rounded-xl bg-slate-200 flex items-center justify-center text-slate-400 font-bold">
                            {{ strtoupper(substr($restaurant->name, 0, 3)) }}
                        </div>
                    @endif

                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-slate-900">{{ $restaurant->name }}</h3>
                        @if($restaurant->setting('receipt_address'))
                            <p class="text-sm text-slate-500 mt-1">{{ $restaurant->setting('receipt_address') }}</p>
                        @endif
                        @if($restaurant->setting('receipt_phone'))
                            <p class="text-sm text-slate-500 mt-1">{{ $restaurant->setting('receipt_phone') }}</p>
                        @endif
                    </div>
                </div>

                <!-- Invoice info card -->
                <div class="glass-card p-5">
                    <div class="flex justify-between text-slate-500 text-sm mb-2">
                        <span>{{ __('Invoice No.') }}</span>
                        <span class="font-medium">{{ $order->invoice_no }}</span>
                    </div>
                    <div class="flex justify-between text-slate-500 text-sm mb-2">
                        <span>{{ __('Date') }}</span>
                        <span>{{ $order->created_at->format('d M Y, H:i') }}</span>
                    </div>
                    @if($order->table_number)
                        <div class="flex justify-between text-slate-500 text-sm mb-2">
                            <span>{{ __('Table') }}</span>
                            <span class="font-medium">{{ $order->table_number }}</span>
                        </div>
                    @endif
                    @if($order->customer_name)
                        <div class="flex justify-between text-slate-500 text-sm mb-2">
                            <span>{{ __('Customer') }}</span>
                            <span class="font-medium">{{ $order->customer_name }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-slate-500 text-sm mb-2">
                        <span>{{ __('Mode') }}</span>
                        <span class="font-medium">{{ $order->type->label() }}</span>
                    </div>
                    <div class="flex justify-between text-slate-500 text-sm mb-2">
                        <span>{{ __('Payment') }}</span>
                        <span class="font-medium">{{ strtoupper($order->payment_method ?? '-') }} / {{ strtoupper($order->payment_status ?? 'unpaid') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-500 text-sm">
                        <span>{{ __('Due') }}</span>
                        <span class="font-medium">{{ number_format(($order->due_paise ?? 0) / 100, 2) }} {{ $order->restaurant->currency }}</span>
                    </div>
                </div>
            </div>

            <!-- Items table -->
            <div class="glass-card p-5 h-fit overflow-y-auto">
                <h3 class="font-bold text-slate-900 text-sm mb-4">{{ __('Items') }}</h3>

                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-start">{{ __('Item') }}</th>
                            @if($order->items->first()?->menuItem?->hsn_sac)
                                <th class="px-3 py-2 text-start">{{ __('HSN/SAC') }}</th>
                            @endif
                            <th class="px-3 py-2 text-end">{{ __('Qty') }}</th>
                            <th class="px-3 py-2 text-end">{{ __('Rate') }}</th>
                            <th class="px-3 py-2 text-end">{{ __('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr class="border-b border-slate-100">
                                <td class="px-3 py-3 font-medium text-slate-700">
                                    {{ $item->name }}
                                    @if($item->modifiers->isNotEmpty())
                                        <div class="text-xs text-slate-500">{{ $item->modifiers->pluck('name')->implode(', ') }}</div>
                                    @endif
                                    @if($item->menuItem?->hsn_sac)
                                        <div class="text-xs text-slate-400">HSN/SAC: {{ $item->menuItem->hsn_sac }}</div>
                                    @endif
                                </td>
                                @if($item->menuItem?->hsn_sac)
                                    <td class="px-3 py-3 text-slate-500">{{ $item->menuItem->hsn_sac }}</td>
                                @endif
                                <td class="px-3 py-3 text-end text-slate-600">{{ $item->qty }}</td>
                                <td class="px-3 py-3 text-end text-slate-500">{{ number_format($item->unit_price_paise / 100, 0) }}</td>
                                <td class="px-3 py-3 text-end font-semibold text-slate-700">{{ number_format($item->line_total_paise / 100, 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if($order->items->isNotEmpty())
                    <tfoot>
                        <tr class="font-bold border-t border-slate-100 pt-3">
                            <td class="px-3 py-3" colspan="2"></td>
                            <td class="px-3 py-3 text-end"></td>
                            <td class="px-3 py-3 text-end font-semibold text-slate-700">{{ number_format($order->subtotal_paise / 100, 0) }}</td>
                            <td class="px-3 py-3 text-end font-semibold text-slate-700">{{ number_format($order->subtotal_paise / 100, 0) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </div>

            <!-- Summary card -->
            <div class="glass-card p-5 h-fit">
                <h3 class="font-bold text-slate-900 text-sm mb-4">{{ __('Summary') }}</h3>

                <dl class="mt-2 space-y-1 text-sm">
                    <div class="flex justify-between text-slate-500">
                        <dt>{{ __('Subtotal') }}</dt>
                        <dd>{{ number_format($order->subtotal_paise / 100, 0) }} {{ $order->restaurant->currency }}</dd>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <dt>{{ __('Discount') }}</dt>
                        <dd>{{ $order->discount_paise > 0 ? '-' : '' }}{{ number_format($order->discount_paise / 100, 0) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold text-slate-800">
                        <dt>{{ __('Tax') }}</dt>
                        <dd>{{ number_format($order->tax_paise / 100, 0) }} {{ $order->restaurant->currency }}</dd>
                    </div>

                    @if($order->tax_regime === 'gst_intra' || $order->tax_regime === 'gst_inter')
                        @if($order->cgst_paise > 0)
                            <div class="flex justify-between text-slate-500 pt-1">
                                <dt>{{ __('CGST') }}</dt>
                                <dd>{{ number_format($order->cgst_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->cgst_paise * 100 / $order->subtotal_paise), 2) }}%</dd>
                            </div>
                        @endif
                        @if($order->sgst_paise > 0)
                            <div class="flex justify-between text-slate-500 pt-1">
                                <dt>{{ __('SGST') }}</dt>
                                <dd>{{ number_format($order->sgst_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->sgst_paise * 100 / $order->subtotal_paise), 2) }}%</dd>
                            </div>
                        @endif
                        @if($order->igst_paise > 0)
                            <div class="flex justify-between text-slate-500 pt-1">
                                <dt>{{ __('IGST') }}</dt>
                                <dd>{{ number_format($order->igst_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->igst_paise * 100 / $order->subtotal_paise), 2) }}%</dd>
                            </div>
                        @endif
                        @if($order->vat_paise > 0)
                            <div class="flex justify-between text-slate-500 pt-1">
                                <dt>{{ __('VAT') }}</dt>
                                <dd>{{ number_format($order->vat_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->vat_paise * 100 / $order->subtotal_paise), 2) }}%</dd>
                            </div>
                        @endif
                    @endif

                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold text-slate-800">
                        <dt>{{ __('Total') }}</dt>
                        <dd>{{ number_format($order->total_paise / 100, 0) }} {{ $order->restaurant->currency }}</dd>
                    </div>
                    <div class="flex justify-between text-slate-500 pt-1">
                        <dt>{{ __('Paid') }}</dt>
                        <dd>{{ number_format(($order->paid_paise ?? 0) / 100, 2) }} {{ $order->restaurant->currency }}</dd>
                    </div>
                    <div class="flex justify-between {{ ($order->due_paise ?? 0) > 0 ? 'text-amber-600 font-semibold' : 'text-emerald-600' }} pt-1">
                        <dt>{{ __('Due') }}</dt>
                        <dd>{{ number_format(($order->due_paise ?? 0) / 100, 2) }} {{ $order->restaurant->currency }}</dd>
                    </div>
                    @if($order->payments->isNotEmpty())
                        <div class="mt-2 border-t border-slate-100 pt-2">
                            <div class="text-xs font-semibold text-slate-500">{{ __('Payments') }}</div>
                            @foreach($order->payments as $payment)
                                <div class="flex justify-between text-xs text-slate-500">
                                    <span>{{ strtoupper($payment->method) }}</span>
                                    <span>{{ number_format($payment->amount_paise / 100, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </dl>
            </div>

            <!-- UPI Payment card -->
            <div class="glass-card p-6 text-center">
                <h3 class="font-bold text-slate-900 mb-4">{{ __('Pay via UPI') }}</h3>

                @if($restaurant->setting('upi_id'))
                    <div class="mb-4">
                        <!-- SVG QR Code -->
                        @php
                            $upiAmount = number_format($order->total_paise / 100, 2);
                            $upiQrUrl = 'upi://pay?pa=' . urlencode($restaurant->setting('upi_id')) . '&pn=' . urlencode($restaurant->setting('upi_name') ?? $restaurant->name) . '&am=' . urlencode($upiAmount) . '&cu=' . $order->restaurant->currency . '&tn=' . urlencode($order->code);
                        @endphp

                        <object data="{{ $upiQrUrl }}" type="image/svg+xml" class="w-48 h-48 mx-auto" alt="UPI QR Code"></object>
                    </div>

                    <p class="text-slate-500 text-sm mb-2">{{ __('Scan to pay with UPI') }}</p>
                    <p class="text-slate-500 text-xs">
                        {{ $restaurant->setting('upi_name') ?? $restaurant->name }} - {{ number_format($order->total_paise / 100, 2) }} {{ $order->restaurant->currency }}
                    </p>
                @else
                    <p class="text-slate-400 text-sm">{{ __('No UPI ID configured. Contact restaurant for payment details.') }}</p>
                @endif
            </div>

        </div>

        <div class="mt-8 text-center text-slate-500 text-xs">
            {{ $restaurant->setting('receipt_footer') ?: __('Thank you for your business!') }}
        </div>
    </div>
</x-admin-layout>
