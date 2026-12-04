<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $restaurant->name }} — {{ __('Table QR codes') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            background: #ffffff;
        }
        .header {
            padding: 0 0 12px 0;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }
        .header h1 { margin: 0; font-size: 18px; }
        .header p { margin: 4px 0 0; font-size: 11px; color: #64748b; }
        .grid { display: flex; flex-wrap: wrap; gap: 16px; }
        .card {
            width: 32%;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 14px;
            text-align: center;
            page-break-inside: avoid;
        }
        .card img { width: 130px; height: 130px; }
        .table { margin-top: 8px; font-size: 13px; font-weight: bold; }
        .hint { margin-top: 4px; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $restaurant->name }} — {{ __('Table QR codes') }}</h1>
        <p>{{ __('Scan the code, enter your name and order from your table.') }}</p>
    </div>

    <div class="grid">
        @foreach ($codes as $code)
            <div class="card">
                <img src="{{ $code['image'] }}" alt="{{ __('Table') }} {{ $code['table'] }}">
                <div class="table">{{ __('Table') }} {{ $code['table'] }}</div>
                <div class="hint">{{ __('Scan to order') }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
