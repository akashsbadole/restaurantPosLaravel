<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $restaurant->name }} — {{ __('Order') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="text-slate-900 antialiased" style="background: #ffffff;">
    <div class="mx-auto max-w-2xl px-4 py-6">

        <header class="border-b border-slate-200 pb-4">
            <h1 class="text-xl font-semibold">{{ $restaurant->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Table') }} <span class="font-semibold text-slate-900">{{ $table }}</span></p>
        </header>

        @if ($errors->any())
            <div class="mt-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('guest.order.store', ['restaurant' => $restaurant, 'table' => $table]) }}" class="mt-6">
            @csrf

            <label for="customer_name" class="block text-sm font-medium">{{ __('Your name') }}</label>
            <input id="customer_name" name="customer_name" type="text" required maxlength="120"
                   value="{{ old('customer_name') }}" placeholder="{{ __('e.g. Rahul') }}"
                   class="mt-1 w-full rounded border border-slate-300 px-3 py-2 text-sm outline-none focus:border-slate-500">

            <div class="mt-6">
                <h2 class="text-lg font-semibold">{{ __('Menu') }}</h2>

                @forelse ($categories as $category)
                    <section class="mt-5">
                        <h3 class="border-b border-slate-200 pb-2 text-sm font-semibold text-slate-700">{{ $category->name }}</h3>
                        <ul class="divide-y divide-slate-100">
                            @foreach ($category->items as $item)
                                <li class="flex items-center justify-between gap-4 py-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium">{{ $item->name }}</p>
                                        <p class="text-xs text-slate-500">₹{{ number_format($item->price_paise / 100, 0) }}</p>
                                    </div>
                                    <input type="number" min="0" max="99" value="0"
                                           name="items[{{ $loop->iteration }}][qty]"
                                           aria-label="{{ __('Quantity for') }} {{ $item->name }}"
                                           class="w-16 rounded border border-slate-300 px-2 py-1 text-center text-sm"
                                           data-quantity
                                           data-price="{{ $item->price_paise }}">
                                    <input type="hidden" name="items[{{ $loop->iteration }}][menu_item_id]" value="{{ $item->id }}">
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @empty
                    <p class="mt-4 text-sm text-slate-500">{{ __('The menu is not ready yet. Please try again soon.') }}</p>
                @endforelse
            </div>

            <label for="notes" class="mt-6 block text-sm font-medium">{{ __('Notes (optional)') }}</label>
            <textarea id="notes" name="notes" rows="2" maxlength="500"
                      class="mt-1 w-full rounded border border-slate-300 px-3 py-2 text-sm outline-none focus:border-slate-500"
                      placeholder="{{ __('Any special instructions?') }}">{{ old('notes') }}</textarea>

            <div class="mt-6 flex items-center justify-between border-t border-slate-200 pt-4">
                <p class="text-sm text-slate-600">{{ __('Total') }}: <span id="order-total" class="font-semibold text-slate-900">₹0</span></p>
                <button type="submit" class="rounded bg-slate-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-800">
                    {{ __('Place order') }}
                </button>
            </div>
        </form>

        <p class="mt-6 text-center text-xs text-slate-400">{{ __('Powered by Appixen POS') }}</p>
    </div>

    <script>
        document.querySelectorAll('[data-quantity]').forEach(function (input) {
            function updateTotal() {
                var paise = 0;
                document.querySelectorAll('[data-quantity]').forEach(function (field) {
                    paise += (parseInt(field.value, 10) || 0) * parseInt(field.dataset.price, 10);
                });
                document.getElementById('order-total').textContent = '₹' + (paise / 100).toFixed(0);
            }
            input.addEventListener('input', updateTotal);
        });
    </script>
</body>
</html>
