<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tax Invoice - {{ $order->code }}</title>
    <style>
        @page {
            size: A4;
            margin: 15mm 20mm 15mm 20mm;
        }
        body {
            font-family: "DejaVu Sans", "Noto Sans", sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .page-break { page-break-after: always; }
        .no-print { display: none; }
        .container {
            max-width: 100%;
        }
        .invoice-header {
            border-bottom: 2px solid #dee2e6;
            padding-bottom: 10mm;
            margin-bottom: 10mm;
        }
        .restaurant-info {
            text-align: center;
            margin-bottom: 15mm;
        }
        .restaurant-name {
            font-size: 24pt;
            font-weight: bold;
            color: #1a1a1a;
            margin-bottom: 2mm;
        }
        .restaurant-gstin {
            font-size: 10pt;
            color: #666;
            margin: 2mm 0;
        }
        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15mm;
        }
        .detail-block {
            flex: 1;
        }
        .detail-block dt {
            font-size: 10pt;
            color: #666;
            margin-bottom: 2mm;
        }
        .detail-block dd {
            font-size: 12pt;
            font-weight: bold;
            color: #1a1a1a;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15mm;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #dee2e6;
            padding: 5mm 3mm;
            font-size: 10pt;
            text-align: left;
        }
        .items-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .items-table .hsn {
            font-size: 9pt;
            color: #666;
        }
        .summary-table {
            width: 100%;
            margin-bottom: 15mm;
        }
        .summary-table td {
            padding: 3mm 0;
            font-size: 11pt;
        }
        .summary-table dt,
        .summary-table dd {
            float: left;
            width: 50%;
        }
        .summary-table dt {
            text-align: right;
            font-size: 10pt;
            color: #666;
            padding-right: 5mm;
        }
        .summary-table dd {
            font-size: 12pt;
            font-weight: bold;
            color: #1a1a1a;
            padding-left: 5mm;
        }
        .total-row {
            border-top: 2px solid #dee2e6;
            padding-top: 5mm;
            margin-top: 5mm;
        }
        .upi-qr {
            text-align: center;
            margin: 10mm 0;
        }
        .upi-qr object {
            width: 150mm;
            height: 150mm;
        }
        .footer {
            margin-top: 20mm;
            font-size: 9pt;
            color: #666;
            text-align: center;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="invoice-header">
        <div class="restaurant-info">
            @if($restaurant->logo)
                <img src="{{ $restaurant->logo }}" alt="{{ $restaurant->name }}" style="width: 60mm; height: auto;">
            @else
                <div class="restaurant-name" style="font-size: 20pt; color: #1a1a1a; margin-bottom: 2mm;">
                    {{ $restaurant->name }}
                </div>
                <div class="restaurant-gstin" style="font-size: 10pt; color: #666;">
                    GSTIN: {{ $restaurant->setting('gstin') ?: 'Not registered' }}
                </div>
            @endif
        </div>

        <div class="invoice-details">
            <div class="detail-block">
                <dt>{{ __('Invoice No.) }}</dt>
                <dd>{{ $order->invoice_no }}</dd>
            </div>
            <div class="detail-block">
                <dt>{{ __('Date') }}</dt>
                <dd>{{ $order->created_at->format('d F Y') }}</dd>
            </div>
            @if($order->table_number)
                <div class="detail-block">
                    <dt>{{ __('Table') }}</dt>
                    <dd>{{ $order->table_number }}</dd>
                </div>
            @endif
            @if($order->customer_name)
                <div class="detail-block">
                    <dt>{{ __('Customer') }}</dt>
                    <dd>{{ $order->customer_name }}</dd>
                </div>
            @endif
        </div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>{{ __('Item') }}</th>
                @if($order->items->first()?->menuItem?->hsn_sac)
                    <th>{{ __('HSN/SAC') }}</th>
                @endif
                <th>{{ __('Qty') }}</th>
                <th>{{ __('Rate') }}</th>
                <th>{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td class="font-medium">{{ $item->name }}</td>
                    @if($item->menuItem?->hsn_sac)
                        <td class="hsn">HSN/SAC: {{ $item->menuItem->hsn_sac }}</td>
                    @endif
                    <td style="text-align: center;">{{ $item->qty }}</td>
                    <td style="text-align: right;">{{ number_format($item->unit_price_paise / 100, 0) }}</td>
                    <td style="text-align: right;">{{ number_format($item->line_total_paise / 100, 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tbody>
            <tr>
                <dt>{{ __('Subtotal') }}</dt>
                <dd>{{ number_format($order->subtotal_paise / 100, 0) }} {{ $order->restaurant->currency }}</dd>
            </tr>
            @if($order->discount_paise > 0)
                <tr>
                    <dt>{{ __('Discount') }}</dt>
                    <dd>−{{ number_format($order->discount_paise / 100, 0) }}</dd>
                </tr>
            @endif
            <tr>
                <dt>{{ __('Tax') }}</dt>
                <dd>{{ number_format($order->tax_paise / 100, 0) }} {{ $order->restaurant->currency }}</dd>
            </tr>

            @if($order->tax_regime === 'gst_intra' || $order->tax_regime === 'gst_inter')
                @if($order->cgst_paise > 0)
                    <tr>
                        <dt>{{ __('CGST') }}</dt>
                        <dd>{{ number_format($order->cgst_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->cgst_paise * 100 / max($order->subtotal_paise, 1)), 2) }}%</dd>
                    </tr>
                @endif
                @if($order->sgst_paise > 0)
                    <tr>
                        <dt>{{ __('SGST') }}</dt>
                        <dd>{{ number_format($order->sgst_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->sgst_paise * 100 / max($order->subtotal_paise, 1)), 2) }}%</dd>
                    </tr>
                @endif
                @if($order->igst_paise > 0)
                    <tr>
                        <dt>{{ __('IGST') }}</dt>
                        <dd>{{ number_format($order->igst_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->igst_paise * 100 / max($order->subtotal_paise, 1)), 2) }}%</dd>
                    </tr>
                @endif
                @if($order->vat_paise > 0)
                    <tr>
                        <dt>{{ __('VAT') }}</dt>
                        <dd>{{ number_format($order->vat_paise / 100, 0) }} {{ $order->restaurant->currency }} @{{ number_format(($order->vat_paise * 100 / max($order->subtotal_paise, 1)), 2) }}%</dd>
                    </tr>
                @endif
            @endif

            <tr class="total-row">
                <dt>{{ __('Total') }}</dt>
                <dd>{{ number_format($order->total_paise / 100, 0) }} {{ $order->restaurant->currency }}</dd>
            </tr>
        </tbody>
    </table>

    <div class="upi-qr">
        @if($upiQrSvg)
            {{ $upiQrSvg }}
        @else
            <p>No UPI ID configured</p>
        @endif
    </div>

    <div class="footer">
        {{ $restaurant->setting('receipt_footer') ?: __('Thank you for your business!') }}
    </div>
</div>
</body>
</html>