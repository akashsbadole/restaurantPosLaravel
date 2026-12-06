<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Kitchen Ticket') }} {{ $order->code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans Mono', 'Courier New', monospace; font-size: 14px; color: #000; line-height: 1.5; background: #fff; }
        .ticket { width: 100%; max-width: 320px; margin: 0 auto; padding: 12px; }
        @media print {
            .no-print { display: none !important; }
            .ticket { padding: 0; max-width: 100%; width: 100%; }
            body { background: #fff; }
            @page { margin: 0; size: auto; }
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .large { font-size: 18px; }
        .xlarge { font-size: 22px; }
        .hr { border-top: 3px solid #000; margin: 8px 0; }
        .hr-thin { border-top: 1px dashed #000; margin: 4px 0; }
        .row { display: flex; justify-content: space-between; margin: 4px 0; }
        .row > span:first-child { flex: 1; }
        .row > span:last-child { text-align: right; white-space: nowrap; padding-left: 12px; flex-shrink: 0; }
        .item { margin: 6px 0; }
        .item-name { font-weight: 700; font-size: 16px; }
        .item-modifiers { font-size: 12px; margin-left: 4px; }
        .item-qty { font-weight: 700; font-size: 18px; }
        .btn-row { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; text-align: center; }
        .btn { padding: 10px 20px; border: 2px solid #000; border-radius: 4px; background: #fff; cursor: pointer; font-size: 14px; font-weight: 700; text-decoration: none; color: #000; }
        .btn-primary { background: #000; color: #fff; }
    </style>
</head>
<body>
    <div class="no-print btn-row">
        <button type="button" onclick="window.print()" class="btn btn-primary">{{ __('Print Kitchen Ticket') }}</button>
        <a href="{{ route('admin.orders.show', $order) }}" class="btn">{{ __('Back to order') }}</a>
    </div>

    <div class="ticket">
        <!-- Header -->
        <div class="center">
            <div class="bold xlarge">{{ $restaurant->name }}</div>
            <div class="bold large">{{ __('KITCHEN TICKET') }}</div>
        </div>

        <div class="hr"></div>

        <!-- Order Info -->
        <div class="row"><span class="bold">{{ __('Order') }}</span><span class="bold large">{{ $order->code }}</span></div>
        <div class="row"><span>{{ __('Type') }}</span><span class="bold">{{ $order->type->label() }}</span></div>
        @if($order->table_number)
            <div class="row"><span>{{ __('Table') }}</span><span class="bold large">{{ $order->table_number }}</span></div>
        @endif
        @if($order->waiter?->name)
            <div class="row"><span>{{ __('Waiter') }}</span><span>{{ $order->waiter->name }}</span></div>
        @endif
        <div class="row"><span>{{ __('Time') }}</span><span class="bold">{{ $order->created_at->format('H:i:s') }}</span></div>

        <div class="hr"></div>

        <!-- Items -->
        @foreach($order->items as $item)
            <div class="item">
                <div class="item-name">{{ $item->qty }} × {{ $item->name }}</div>
                @if($item->modifiers->isNotEmpty())
                    <div class="item-modifiers">+ {{ $item->modifiers->pluck('name')->implode(', ') }}</div>
                @endif
                @if($item->notes)
                    <div class="item-modifiers"><strong>{{ __('Notes:') }}</strong> {{ $item->notes }}</div>
                @endif
            </div>
        @endforeach

        <div class="hr"></div>

        <!-- Footer -->
        <div class="center">
            <div class="muted">{{ $order->items->count() }} {{ __('item(s)') }}</div>
            <div class="muted">{{ __('Prepared by kitchen') }}</div>
        </div>
    </div>
</body>
</html>