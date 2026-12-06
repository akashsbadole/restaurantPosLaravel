<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $order->code }}</title>
    <style>
        @page { margin: 4mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; line-height: 1.35; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .muted { color: #555; }
        .hr { border-top: 1px dashed #999; margin: 6px 0; }
        .row { display: table; width: 100%; }
        .row > span, .row > div { display: table-cell; vertical-align: top; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 2px 0; vertical-align: top; }
        th { font-size: 9px; color: #555; border-bottom: 1px dashed #999; }
        .totals td { padding: 1px 0; }
        .grand { font-size: 12px; font-weight: 700; border-top: 1px dashed #999; border-bottom: 1px dashed #999; }
        .qr { text-align: center; margin-top: 8px; }
        .footer { margin-top: 8px; text-align: center; font-size: 9px; }
    </style>
</head>
<body>
    <div class="center bold" style="font-size:14px;">{{ $restaurant->name }}</div>
    @if($restaurant->setting('receipt_address'))<div class="center muted">{{ $restaurant->setting('receipt_address') }}</div>@endif
    @if($restaurant->setting('receipt_phone'))<div class="center muted">{{ $restaurant->setting('receipt_phone') }}</div>@endif
    @if($restaurant->setting('gstin'))<div class="center muted">GSTIN: {{ $restaurant->setting('gstin') }}</div>@endif

    <div class="hr"></div>
    <div class="row"><span>Receipt</span><span class="right bold">{{ $order->code }}</span></div>
    <div class="row"><span>Invoice</span><span class="right">{{ $order->invoice_no ?? '-' }}</span></div>
    <div class="row"><span>Date</span><span class="right">{{ $order->created_at->format('d-m-Y H:i') }}</span></div>
    <div class="row"><span>Type</span><span class="right">{{ $order->type->label() }}</span></div>
    @if($order->table_number)<div class="row"><span>Table</span><span class="right">{{ $order->table_number }}</span></div>@endif
    @if($order->customer_name)<div class="row"><span>Customer</span><span class="right">{{ $order->customer_name }}</span></div>@endif
    @if($order->customer_phone)<div class="row"><span>Phone</span><span class="right">{{ $order->customer_phone }}</span></div>@endif

    <div class="hr"></div>
    <table>
        <thead>
            <tr>
                <th style="text-align:left;">Item</th>
                <th style="text-align:center;width:28px;">Qty</th>
                <th style="text-align:right;width:48px;">Amt</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->name }}@if($item->modifiers->isNotEmpty())<div class="muted" style="font-size:8px;">{{ $item->modifiers->pluck('name')->implode(', ') }}</div>@endif</td>
                    <td class="center">{{ $item->qty }}</td>
                    <td class="right">{{ number_format($item->line_total_paise / 100, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="hr"></div>
    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ number_format($order->subtotal_paise / 100, 2) }}</td></tr>
        @if($order->discount_paise > 0)
            <tr><td>Discount{{ $order->discount_reason ? ' ('.$order->discount_reason.')' : '' }}</td><td class="right">-{{ number_format($order->discount_paise / 100, 2) }}</td></tr>
        @endif
        @if($order->tax_paise > 0)
            <tr><td>Tax</td><td class="right">{{ number_format($order->tax_paise / 100, 2) }}</td></tr>
        @endif
        @if($order->cgst_paise > 0)<tr><td>CGST</td><td class="right">{{ number_format($order->cgst_paise / 100, 2) }}</td></tr>@endif
        @if($order->sgst_paise > 0)<tr><td>SGST</td><td class="right">{{ number_format($order->sgst_paise / 100, 2) }}</td></tr>@endif
        @if($order->igst_paise > 0)<tr><td>IGST</td><td class="right">{{ number_format($order->igst_paise / 100, 2) }}</td></tr>@endif
        <tr class="grand"><td style="padding:4px 0;">TOTAL</td><td class="right" style="padding:4px 0;">{{ number_format($order->total_paise / 100, 2) }} {{ $order->restaurant->currency }}</td></tr>
        <tr><td>Payment</td><td class="right">{{ strtoupper($order->payment_method ?? '-') }} / {{ strtoupper($order->payment_status ?? 'unpaid') }}</td></tr>
        <tr><td>Paid</td><td class="right">{{ number_format(($order->paid_paise ?? 0) / 100, 2) }}</td></tr>
        <tr><td>Due</td><td class="right">{{ number_format(($order->due_paise ?? 0) / 100, 2) }}</td></tr>
        @if(($order->refund_paise ?? 0) > 0)<tr><td>Refund</td><td class="right">{{ number_format($order->refund_paise / 100, 2) }}</td></tr>@endif
        @foreach($order->payments as $payment)
            <tr><td class="muted">Paid ({{ strtoupper($payment->method) }})</td><td class="right muted">{{ number_format($payment->amount_paise / 100, 2) }}</td></tr>
        @endforeach
    </table>

    @if($upiQrSvg)
        <div class="qr">
            {!! $upiQrSvg !!}
            <div class="muted" style="margin-top:2px;">Scan to pay UPI</div>
        </div>
    @endif

    <div class="footer">
        <div>{{ $restaurant->setting('receipt_footer') ?: 'Thank you! Visit again.' }}</div>
        <div class="muted">Powered by Appixen</div>
    </div>
</body>
</html>
