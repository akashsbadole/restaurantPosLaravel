<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Order online') }} — {{ $restaurant->name }}</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <div class="mx-auto max-w-3xl px-4 py-6" x-data="onlineApp()">
        <header class="mb-4">
            <h1 class="text-2xl font-extrabold">{{ $restaurant->name }}</h1>
            <p class="text-sm text-slate-500">{{ __('Order online for takeaway or delivery') }}</p>
        </header>

        @if (session('status'))
            <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('online.order.store', $restaurant) }}" @submit="onSubmit">
            @csrf
            <input type="hidden" name="items" :value="itemsPayload()">
            <input type="hidden" name="type" :value="type">
            <input type="hidden" name="customer_name" :value="customerName">
            <input type="hidden" name="customer_phone" :value="customerPhone">
            <input type="hidden" name="address" :value="address">
            <input type="hidden" name="notes" :value="notes">

            @foreach ($categories as $category)
                <section class="mb-4">
                    <h2 class="mb-2 text-sm font-bold text-slate-700">{{ $category->name }}</h2>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($category->items as $item)
                            <button type="button" @click="add(byId[{{ $item->id }}])"
                                    class="rounded-xl border border-slate-200 bg-white p-3 text-left shadow-sm hover:border-blue-300">
                                <div class="text-sm font-semibold text-slate-700">{{ $item->name }}</div>
                                <div class="text-xs font-bold text-blue-600">₹{{ number_format($item->price_paise / 100, 0) }}</div>
                            </button>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section class="mb-4 rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="mb-2 text-sm font-bold">{{ __('Your cart') }}</h2>
                <template x-for="(line, i) in cart" :key="i">
                    <div class="flex items-center justify-between border-b border-slate-100 py-1.5 text-sm">
                        <span><span x-text="line.name"></span> <span class="text-xs text-slate-400" x-text="(line.modifiers||[]).map(m=>m.name).join(', ')"></span></span>
                        <span class="flex items-center gap-2">
                            <button type="button" @click="dec(i)" class="h-6 w-6 rounded border border-slate-200">-</button>
                            <span x-text="line.qty"></span>
                            <button type="button" @click="inc(i)" class="h-6 w-6 rounded border border-slate-200">+</button>
                            <span class="w-16 text-right" x-text="'₹'+((line.price*line.qty)/100).toFixed(0)"></span>
                        </span>
                    </div>
                </template>
                <div class="mt-2 flex justify-between text-sm font-bold"><span>{{ __('Total') }}</span><span x-text="'₹'+(total/100).toFixed(0)"></span></div>
            </section>

            <section class="mb-4 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
                <div class="sm:col-span-2 flex gap-2">
                    <button type="button" @click="type='takeaway'" :class="type==='takeaway'?'bg-blue-600 text-white':'bg-slate-100'" class="rounded-lg px-3 py-1.5 text-sm font-semibold">{{ __('Takeaway') }}</button>
                    <button type="button" @click="type='delivery'" :class="type==='delivery'?'bg-blue-600 text-white':'bg-slate-100'" class="rounded-lg px-3 py-1.5 text-sm font-semibold">{{ __('Delivery') }}</button>
                </div>
                <div><label class="text-xs text-slate-500">{{ __('Name') }}</label><input x-model="customerName" class="mt-1 w-full rounded-lg border-slate-200 text-sm" required></div>
                <div><label class="text-xs text-slate-500">{{ __('Phone') }}</label><input x-model="customerPhone" class="mt-1 w-full rounded-lg border-slate-200 text-sm" required></div>
                <div class="sm:col-span-2" x-show="type==='delivery'"><label class="text-xs text-slate-500">{{ __('Address') }}</label><input x-model="address" class="mt-1 w-full rounded-lg border-slate-200 text-sm"></div>
                <div class="sm:col-span-2"><label class="text-xs text-slate-500">{{ __('Notes') }}</label><input x-model="notes" class="mt-1 w-full rounded-lg border-slate-200 text-sm"></div>
                @if ($deliveryFeePaise > 0)
                    <p class="sm:col-span-2 text-xs text-slate-500">{{ __('Delivery fee') }}: ₹{{ number_format($deliveryFeePaise / 100, 2) }}</p>
                @endif
            </section>

            <button type="submit" :disabled="cart.length===0" class="w-full rounded-xl bg-blue-600 py-3 font-semibold text-white disabled:opacity-50">{{ __('Place order') }}</button>
        </form>

        <div x-show="picker" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @click.self="closePicker()">
            <div class="max-h-[80vh] w-full overflow-auto rounded-t-2xl bg-white p-4 sm:max-w-md sm:rounded-2xl">
                <div class="flex items-center justify-between"><h3 class="font-bold" x-text="picker?.item?.name"></h3><button type="button" @click="closePicker()" class="text-slate-400">&#10005;</button></div>
                <template x-for="group in (picker?.groups||[])" :key="group.id">
                    <div class="mt-3">
                        <div class="text-xs font-semibold text-slate-600" x-text="`${group.name} (${group.min_select}-${group.max_select})`"></div>
                        <template x-for="opt in group.options" :key="opt.id">
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="rounded border-slate-300" :checked="isChecked(group.id,opt.id)" @change="toggle(group,opt)"><span x-text="opt.name"></span><span class="text-xs text-slate-400" x-text="'+₹'+(opt.price/100)"></span></label>
                        </template>
                    </div>
                </template>
                <button type="button" @click="confirm()" class="mt-4 w-full rounded-xl bg-blue-600 py-2 font-semibold text-white">{{ __('Add') }}</button>
            </div>
        </div>
    </div>

    @php
        $onlineItems = $categories->flatMap(fn ($c) => $c->items)->map(fn ($i) => [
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
        function onlineApp() {
            const items = @json($onlineItems);
            const byId = {};
            items.forEach(i => byId[i.id] = i);
            return {
                items, byId,
                cart: [], picker: null, type: 'takeaway',
                customerName: '', customerPhone: '', address: '', notes: '',
                get total() {
                    const sub = this.cart.reduce((s, l) => s + l.price * l.qty, 0);
                    return this.type === 'delivery' ? sub + {{ $deliveryFeePaise }} : sub;
                },
                add(item) {
                    if (item.modifiers && item.modifiers.length) {
                        const selections = {}; item.modifiers.forEach(g => selections[g.id] = []);
                        this.picker = { item, groups: item.modifiers, selections }; return;
                    }
                    this.push(item, []);
                },
                push(item, mods) {
                    const extra = mods.reduce((s, m) => s + m.price, 0);
                    this.cart.push({ id: item.id, name: item.name, price: item.price + extra, qty: 1, modifiers: mods });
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
                    this.picker.groups.forEach(g => (this.picker.selections[g.id] || []).forEach(id => { const o = g.options.find(x => x.id === id); if (o) mods.push({ id: o.id, name: o.name, price: o.price }); }));
                    this.push(this.picker.item, mods); this.closePicker();
                },
                closePicker() { this.picker = null; },
                inc(i) { this.cart[i].qty++; }, dec(i) { if (this.cart[i].qty > 1) this.cart[i].qty--; else this.cart.splice(i, 1); },
                itemsPayload() { return JSON.stringify(this.cart.map(l => ({ menu_item_id: l.id, qty: l.qty, modifiers: (l.modifiers || []).map(m => m.id) }))); },
                onSubmit() { return this.cart.length > 0 && this.customerName && this.customerPhone; },
            };
        }
    </script>
</body>
</html>