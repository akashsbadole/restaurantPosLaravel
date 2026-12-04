<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pricing - Appixen POS</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 font-sans">
  <main class="max-w-6xl mx-auto px-6 py-16">
    <div class="flex items-center justify-between gap-4"><a href="/" class="text-xl font-bold text-blue-700">Appixen POS</a><a href="{{ route('register') }}" class="px-4 py-2 rounded bg-blue-600 text-white text-sm">Start 14-day trial</a></div>
    <h1 class="mt-10 text-4xl font-bold">Single plan. All features. ₹255/month.</h1>
    <p class="mt-3 text-slate-600 max-w-3xl">One simple plan for a single restaurant: all currently implemented Appixen POS features included. No platform fees, no hidden charges. Applicable government taxes, if any, are shown at checkout/invoice.</p>

    <div class="mt-10 grid lg:grid-cols-3 gap-6">
      @foreach($plans as $plan)
        @php $isObj=is_object($plan); $code=$isObj?($plan->code??strtolower($plan->name)):$plan['code']; $name=$isObj?$plan->name:$plan['name']; $price=$isObj?$plan->price_paise:$plan['price_paise']; $desc=$isObj?($plan->description??''):$plan['description']??''; @endphp
        <div class="bg-white border border-blue-600 ring-1 ring-blue-600 rounded-xl p-6 lg:col-span-1">
          <div class="text-xs font-semibold text-blue-700 mb-2">Single Plan</div>
          <h2 class="text-xl font-semibold">{{ $name }}</h2>
          <p class="text-sm text-slate-500 mt-1">{{ $desc }}</p>
          <div class="mt-3 text-4xl font-bold">?{{ number_format($price/100,0) }}<span class="text-sm font-normal text-slate-500">/month</span></div>
          <p class="mt-2 text-sm text-green-700 font-medium">No platform fees ? No hidden charges</p>
          <ul class="mt-5 space-y-2 text-sm text-slate-700">
            <li>1 restaurant / single store</li>
            <li>Unlimited staff members</li>
            <li>Unlimited menu items</li>
            @foreach($features as $f)<li class="flex gap-2"><span class="text-green-600">?</span><span>{{ $f }}</span></li>@endforeach
          </ul>
          <a href="{{ route('register') }}" class="mt-6 block text-center px-4 py-2 rounded bg-blue-600 text-white">Start 14-day trial</a>
        </div>
      @endforeach

      <div class="bg-white border border-slate-200 rounded-xl p-6 lg:col-span-2 overflow-x-auto">
        <h2 class="text-xl font-semibold">How Appixen compares</h2>
        <p class="text-sm text-slate-500 mt-1">Typical market ranges for similar restaurant POS plans; actual competitor pricing varies by vendor and taxes/add-ons.</p>
        <table class="min-w-full mt-4 text-sm border">
          <thead><tr class="bg-slate-50"><th class="p-2 border text-left">Area</th><th class="p-2 border text-left">Appixen</th><th class="p-2 border text-left">Typical higher-priced POS</th></tr></thead>
          <tbody>
            @foreach($comparison as $row)
              <tr><td class="p-2 border font-medium">{{ $row['area'] }}</td><td class="p-2 border text-green-700">{{ $row['appixen'] }}</td><td class="p-2 border text-slate-600">{{ $row['others'] }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-12 bg-white border border-slate-200 rounded-xl p-6 text-sm text-slate-700">
      <h2 class="font-semibold text-lg">Payments, tax & refunds</h2>
      <ul class="mt-3 list-disc pl-5 space-y-1">
        <li>Price: ₹255/month in INR. No platform fees, no hidden charges.</li>
        <li>Applicable government taxes (e.g., GST), if any, may be added as required and shown at checkout/invoice.</li>
        <li>14-day trial starts on registration. Choose the plan to continue after trial.</li>
        <li>Subscriptions renew monthly unless canceled. Refunds: generally non-refundable once a billing period starts, except duplicate/erroneous charges or where required by law.</li>
        <li>Payment data is handled by configured gateways; Appixen stores payment references/status, not full card details.</li>
      </ul>
    </div>
  </main>
  @include('components.cookie-banner')
</body>
</html>