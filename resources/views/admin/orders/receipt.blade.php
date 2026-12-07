<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Receipt') }} {{ $order->code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans Mono', 'Courier New', monospace; font-size: 12px; color: #000; line-height: 1.35; background: #fff; }
        .receipt { width: 100%; max-width: 320px; margin: 0 auto; padding: 8px; }
        @media print {
            .no-print { display: none !important; }
            .receipt { padding: 4mm; max-width: 100%; width: 100%; }
            body { background: #fff; }
            @page { margin: 3mm; size: auto; }
        }
        /* Thermal printer: 58mm ~ 320px at 203 DPI, 80mm ~ 440px */
        @media print and (max-width: 350px) {
            .receipt { font-size: 11px; }
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .muted { color: #444; font-size: 10px; }
        .hr { border-top: 1px dashed #888; margin: 6px 0; }
        .hr-thick { border-top: 2px solid #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; margin: 3px 0; }
        .row > span:first-child { flex: 1; white-space: normal; }
        .row > span:last-child { text-align: right; white-space: nowrap; padding-left: 8px; flex-shrink: 0; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0; }
        th, td { padding: 2px 0; vertical-align: top; }
        th { font-size: 10px; color: #444; border-bottom: 1px dashed #888; text-align: left; }
        td { font-size: 11px; }
        .text-end { text-align: right; }
        .totals { width: 100%; }
        .totals td { padding: 2px 0; }
        .grand { font-size: 13px; font-weight: 700; border-top: 1px dashed #888; border-bottom: 1px dashed #888; padding-top: 4px; padding-bottom: 4px; }
        .qr { text-align: center; margin: 8px 0; }
        .qr img { width: 120px; height: 120px; }
        .footer { margin-top: 8px; text-align: center; font-size: 9px; color: #666; }
        .logo-placeholder { width: 60px; height: 36px; border: 1px dashed #aaa; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; color: #888; font-weight: 700; font-size: 12px; margin-bottom: 4px; }
        .logo { max-height: 36px; width: auto; margin-bottom: 4px; }
        .btn-row { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 8px; }
        .btn { padding: 6px 12px; border: 1px solid #ccc; border-radius: 4px; background: #fff; cursor: pointer; font-size: 11px; text-decoration: none; color: #333; }
        .btn-primary { background: #000; border-color: #000; color: #fff; }
        .item-row { display: flex; margin: 4px 0; }
        .item-name { flex: 1; }
        .item-qty { width: 36px; text-align: center; }
        .item-price { width: 60px; text-align: right; }
        .item-total { width: 60px; text-align: right; font-weight: 700; }
        .modifiers { font-size: 9px; color: #555; margin-left: 4px; line-height: 1.3; }
        .hsn { font-size: 9px; color: #666; margin-left: 4px; }
        /* Kitchen ticket style */
        .kitchen-ticket { border: 2px solid #000; padding: 8px; font-weight: 700; }
        .kitchen-ticket .hr { border-top: 2px solid #000; }
    </style>
</head>
<body>
    <div class="no-print btn-row">
        <button type="button" onclick="window.print()" class="btn btn-primary">{{ __('Print receipt') }}</button>
        <a href="{{ route('admin.orders.receipt.pdf', $order) }}" target="_blank" class="btn">{{ __('Open PDF') }}</a>
        @if($restaurant->setting('whatsapp_number'))
            <a href="{{ \App\Support\WhatsApp::link($restaurant->setting('whatsapp_number'), $waText) }}" target="_blank" rel="noopener" class="btn">{{ __('WhatsApp') }}</a>
        @endif
        <a href="{{ route('admin.orders.show', $order) }}" class="btn">{{ __('Back to order') }}</a>
    </div>

    <div class="receipt">
        <!-- Header -->
        <div class="center">
            @if($restaurant->logo)
                <img src="{{ $restaurant->logo }}" alt="{{ $restaurant->name }}" class="logo">
            @else
                <div class="logo-placeholder">{{ strtoupper(substr($restaurant->name, 0, 3)) }}</div>
            @endif
            <div class="bold" style="font-size: 14px; margin: 2px 0;">{{ $restaurant->name }}</div>
            @if($restaurant->setting('receipt_address'))
                <div class="muted">{{ $restaurant->setting('receipt_address') }}</div>
            @endif
            @if($restaurant->setting('receipt_phone'))
                <div class="muted">{{ $restaurant->setting('receipt_phone') }}</div>
            @endif
            @if($restaurant->setting('gstin'))
                <div class="muted">GSTIN: {{ $restaurant->setting('gstin') }}</div>
            @endif
        </div>

        <div class="hr-thick"></div>

        <!-- Order Info -->
        <div class="row"><span>{{ __('Receipt') }}</span><span class="bold">{{ $order->code }}</span></div>
        <div class="row"><span>{{ __('Invoice') }}</span><span>{{ $order->invoice_no ?? '-' }}</span></div>
        <div class="row"><span>{{ __('Date') }}</span><span>{{ $order->created_at->format('d-m-Y H:i') }}</span></div>
        <div class="row"><span>{{ __('Type') }}</span><span class="bold">{{ $order->type->label() }}</span></div>
        @if($order->table_number)
            <div class="row"><span>{{ __('Table') }}</span><span class="bold">{{ $order->table_number }}</span></div>
        @endif
        @if($order->customer_name)
            <div class="row"><span>{{ __('Customer') }}</span><span class="bold">{{ $order->customer_name }}</span></div>
        @endif
        @if($order->customer_phone)
            <div class="row"><span>{{ __('Phone') }}</span><span>{{ $order->customer_phone }}</span></div>
        @endif

        <div class="hr"></div>

        <!-- Items -->
        @foreach($order->items as $item)
            <div class="item-row">
                <div class="item-name">
                    <div class="bold">{{ $item->name }}</div>
                    @if($item->modifiers->isNotEmpty())
                        <div class="modifiers">{{ $item->modifiers->pluck('name')->implode(', ') }}</div>
                    @endif
                    @if($item->menuItem?->hsn_sac)
                        <div class="hsn">HSN/SAC: {{ $item->menuItem->hsn_sac }}</div>
                    @endif
                </div>
                <div class="item-qty">{{ $item->qty }}</div>
                <div class="item-price">{{ number_format($item->unit_price_paise / 100, 2) }}</div>
                <div class="item-total">{{ number_format($item->line_total_paise / 100, 2) }}</div>
            </div>
        @endforeach

        <div class="hr"></div>

        <!-- Totals -->
        <table class="totals">
            <tr><td>{{ __('Subtotal') }}</td><td class="text-end">{{ number_format($order->subtotal_paise / 100, 2) }}</td></tr>
            @if($order->discount_paise > 0)
                <tr><td>{{ __('Discount') }}{{ $order->discount_reason ? ' ('.$order->discount_reason.')' : '' }}</td><td class="text-end">-{{ number_format($order->discount_paise / 100, 2) }}</td></tr>
            @endif
            @if($order->tax_paise > 0)
                <tr><td>{{ __('Tax') }}</td><td class="text-end">{{ number_format($order->tax_paise / 100, 2) }}</td></tr>
            @endif
            @if($order->tax_regime === 'gst_intra' || $order->tax_regime === 'gst_inter')
                @php
                    $taxableBase = $order->subtotal_paise - $order->discount_paise;
                    $cgstRate = $order->tax_rate !== null ? $order->tax_rate / 2 : ($taxableBase > 0 ? $order->cgst_paise * 100 / $taxableBase : 0);
                    $sgstRate = $order->tax_rate !== null ? $order->tax_rate / 2 : ($taxableBase > 0 ? $order->sgst_paise * 100 / $taxableBase : 0);
                    $igstRate = $order->tax_rate !== null ? $order->tax_rate : ($taxableBase > 0 ? $order->igst_paise * 100 / $taxableBase : 0);
                @endphp
                @if($order->cgst_paise > 0)
                    <tr><td class="muted">{{ __('CGST') }} {{ number_format($cgstRate, 2) }}%</td><td class="text-end muted">{{ number_format($order->cgst_paise / 100, 2) }}</td></tr>
                @endif
                @if($order->sgst_paise > 0)
                    <tr><td class="muted">{{ __('SGST') }} {{ number_format($sgstRate, 2) }}%</td><td class="text-end muted">{{ number_format($order->sgst_paise / 100, 2) }}</td></tr>
                @endif
                @if($order->igst_paise > 0)
                    <tr><td class="muted">{{ __('IGST') }} {{ number_format($igstRate, 2) }}%</td><td class="text-end muted">{{ number_format($order->igst_paise / 100, 2) }}</td></tr>
                @endif
            @endif
            <tr class="grand"><td>{{ __('TOTAL') }}</td><td class="text-end">{{ number_format($order->total_paise / 100, 2) }} {{ $order->restaurant->currency }}</td></tr>
            <tr><td>{{ __('Payment') }}</td><td class="text-end">{{ strtoupper($order->payment_method ?? '-') }} / {{ strtoupper($order->payment_status ?? 'unpaid') }}</td></tr>
            <tr><td>{{ __('Paid') }}</td><td class="text-end">{{ number_format(($order->paid_paise ?? 0) / 100, 2) }}</td></tr>
            <tr><td>{{ __('Due') }}</td><td class="text-end {{ ($order->due_paise ?? 0) > 0 ? 'bold' : '' }}">{{ number_format(($order->due_paise ?? 0) / 100, 2) }}</td></tr>
            @if(($order->refund_paise ?? 0) > 0)
                <tr><td>{{ __('Refund') }}</td><td class="text-end">{{ number_format($order->refund_paise / 100, 2) }}</td></tr>
            @endif
            @foreach($order->payments as $payment)
                <tr><td class="muted">Paid ({{ strtoupper($payment->method) }})</td><td class="text-end muted">{{ number_format($payment->amount_paise / 100, 2) }}</td></tr>
            @endforeach
        </table>

        <div class="hr"></div>

        <!-- UPI QR -->
        @if($restaurant->setting('upi_id'))
            <div class="center">
                <div class="bold" style="margin-bottom: 4px;">{{ __('Pay via UPI') }}</div>
                <div class="qr">
                    {!! $upiQrSvg !!}
                </div>
                <div class="muted" style="margin-top: 4px;">{{ __('Scan to pay with UPI') }}</div>
                <div class="muted" style="font-size: 9px;">{{ $restaurant->setting('upi_name') ?? $restaurant->name }} - {{ number_format($order->total_paise / 100, 2) }} {{ $order->restaurant->currency }}</div>
            </div>
            <div class="hr"></div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <div>{{ $restaurant->setting('receipt_footer') ?: __('Thank you for your business!') }}</div>
            <div class="muted">Powered by Appixon</div>
        </div>
    </div>
</body>
</html>