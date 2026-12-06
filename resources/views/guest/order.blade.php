<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $restaurant->name }} — {{ __('Order') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="text-slate-900 antialiased" style="background: #ffffff;">
    <div class="mx-auto max-w-2xl px-4 py-6" x-data="guestOrder()">
        <header class="border-b border-slate-200 pb-4">
            <h1 class="text-xl font-semibold">{{ $restaurant->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Table') }} <span class="font-semibold text-slate-900">{{ $table }}</span></p>
            @if ($lastOrder)
                <a href="{{ route('guest.order.confirmation', ['restaurant' => $restaurant, 'table' => $table, 'order' => $lastOrder->id]) }}" class="mt-2 inline-block text-xs text-slate-500 underline">{{ __('Your last order') }}: {{ $lastOrder->code }} ({{ $lastOrder->status->label() }})</a>
            @endif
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

        <div x-show="error" x-cloak class="mt-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-700" x-text="error"></div>

        <div class="mt-6">
            <label for="customer_name" class="block text-sm font-medium">{{ __('Your name') }}</label>
            <input id="customer_name" x-model="customerName" type="text" required maxlength="120"
                   value="{{ old('customer_name', $lastOrder?->customer_name) }}" placeholder="{{ __('e.g. Rahul') }}"
                   class="mt-1 w-full rounded border border-slate-300 px-3 py-2 text-sm outline-none focus:border-slate-500">

            <h2 class="mt-6 text-lg font-semibold">{{ __('Menu') }}</h2>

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
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-400" x-show="qtyOf({{ $item->id }}) > 0" x-text="qtyOf({{ $item->id }}) + ' × ₹' + (lineTotal({{ $item->id }}) / 100).toFixed(0)"></span>
                                    <button type="button" @click="add(byId[{{ $item->id }}])" class="rounded border border-slate-300 px-3 py-1 text-sm hover:bg-slate-50">{{ __('Add') }}</button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <p class="mt-4 text-sm text-slate-500">{{ __('The menu is not ready yet. Please try again soon.') }}</p>
            @endforelse
        </div>

        <label for="notes" class="mt-6 block text-sm font-medium">{{ __('Notes (optional)') }}</label>
        <textarea id="notes" x-model="notes" rows="2" maxlength="500"
                  class="mt-1 w-full rounded border border-slate-300 px-3 py-2 text-sm outline-none focus:border-slate-500"
                  placeholder="{{ __('Any special instructions?') }}">{{ old('notes') }}</textarea>

        <div class="mt-6 flex items-center justify-between border-t border-slate-200 pt-4">
            <p class="text-sm text-slate-600">{{ __('Total') }}: <span class="font-semibold text-slate-900">₹<span x-text="(total / 100).toFixed(0)"></span></span></p>
            <button type="button" @click="submit()" :disabled="submitting || cartCount === 0"
                    class="rounded bg-slate-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50">
                <span x-text="submitting ? '{{ __('Placing...') }}' : '{{ __('Place order') }}'"></span>
            </button>
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">{{ __('Powered by Appixen POS') }}</p>
    </div>

    <!-- Modifier picker -->
    <div x-show="picker" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @click.self="closePicker()">
        <div class="max-h-[80vh] w-full overflow-auto rounded-t-2xl bg-white p-4 sm:max-w-md sm:rounded-2xl">
            <div class="flex items-center justify-between">
                <h3 class="font-bold" x-text="picker?.item?.name"></h3>
                <button type="button" @click="closePicker()" class="text-slate-400">&#10005;</button>
            </div>
            <template x-for="group in (picker?.groups || [])" :key="group.id">
                <div class="mt-3">
                    <div class="text-xs font-semibold text-slate-600" x-text="`${group.name} (${group.min_select}-${group.max_select})`"></div>
                    <template x-for="opt in group.options" :key="opt.id">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" class="rounded border-slate-300" :checked="isChecked(group.id, opt.id)" @change="toggle(group, opt)">
                            <span x-text="opt.name"></span>
                            <span class="text-xs text-slate-400" x-text="'+₹' + (opt.price / 100)"></span>
                        </label>
                    </template>
                </div>
            </template>
            <button type="button" @click="confirm()" class="mt-4 w-full rounded-xl bg-slate-900 py-2 font-semibold text-white">{{ __('Add to order') }}</button>
        </div>
    </div>

    @php
        $guestItems = $categories->flatMap(fn ($c) => $c->items)->map(fn ($i) => [
            'id' => $i->id,
            'name' => $i->name,
            'price' => $i->price_paise,
            'modifiers' => $i->modifierGroups->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'min_select' => $g->min_select,
                'max_select' => $g->max_select,
                'options' => $g->options->map(fn ($o) => ['id' => $o->id, 'name' => $o->name, 'price' => $o->price_paise])->values(),
            ])->values(),
        ])->values();
    @endphp
    <script>
        function guestOrder() {
            const items = @json($guestItems);
            const byId = {};
            items.forEach(i => byId[i.id] = i);

            return {
                items, byId,
                lines: {},
                picker: null,
                customerName: @json(old('customer_name', $lastOrder?->customer_name)),
                notes: @json(old('notes')),
                error: '',
                submitting: false,
                get cartCount() { return Object.values(this.lines).reduce((s, l) => s + l.qty, 0); },
                get total() { return Object.values(this.lines).reduce((s, l) => s + l.price * l.qty, 0); },
                qtyOf(id) { return this.lines[id]?.qty || 0; },
                lineTotal(id) { return this.lines[id] ? this.lines[id].price * this.lines[id].qty : 0; },
                add(item) {
                    if (item.modifiers && item.modifiers.length) {
                        const selections = {}; item.modifiers.forEach(g => selections[g.id] = []);
                        this.picker = { item, groups: item.modifiers, selections };
                        return;
                    }
                    this.push(item, []);
                },
                push(item, mods) {
                    const extra = mods.reduce((s, m) => s + m.price, 0);
                    const price = item.price + extra;
                    const sig = item.id + '|' + mods.map(m => m.id).sort().join(',');
                    const key = sig;
                    if (this.lines[key]) { this.lines[key].qty += 1; }
                    else { this.lines[key] = { id: item.id, name: item.name, price, qty: 1, modifiers: mods, sig }; }
                },
                isChecked(g, o) { return (this.picker?.selections?.[g] || []).includes(o); },
                toggle(group, opt) {
                    const list = this.picker.selections[group.id] || [];
                    if (list.includes(opt.id)) this.picker.selections[group.id] = list.filter(x => x !== opt.id);
                    else { const n = list.concat(opt.id); if (group.max_select && n.length > group.max_select) n.shift(); this.picker.selections[group.id] = n; }
                },
                confirm() {
                    if (!this.picker) return;
                    const mods = [];
                    this.picker.groups.forEach(g => (this.picker.selections[g.id] || []).forEach(id => {
                        const o = g.options.find(x => x.id === id);
                        if (o) mods.push({ id: o.id, name: o.name, price: o.price });
                    }));
                    this.push(this.picker.item, mods);
                    this.closePicker();
                },
                closePicker() { this.picker = null; },
                async submit() {
                    if (this.cartCount === 0 || !this.customerName) { this.error = '{{ __('Please add items and your name.') }}'; return; }
                    this.submitting = true;
                    this.error = '';
                    const payload = {
                        customer_name: this.customerName,
                        notes: this.notes,
                        items: Object.values(this.lines).map(l => ({ menu_item_id: l.id, qty: l.qty, modifiers: (l.modifiers || []).map(m => m.id) })),
                    };
                    try {
                        const res = await fetch(@json(route('guest.order.store', ['restaurant' => $restaurant, 'table' => $table])), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify(payload),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.error = data?.message || Object.values(data?.errors || {}).flat()[0] || '{{ __('Could not place order.') }}';
                            this.submitting = false;
                            return;
                        }
                        window.location.href = data.redirect_url;
                    } catch (e) {
                        this.error = '{{ __('Network error. Please try again.') }}';
                        this.submitting = false;
                    }
                },
            };
        }
    </script>
</body>
</html>