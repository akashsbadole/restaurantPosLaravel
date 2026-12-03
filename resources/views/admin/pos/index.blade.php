<x-admin-layout :title="__('Point of Sale')">
    <div x-data="posApp()" class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            @if (session('status'))
                <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @forelse ($categories as $category)
                <div class="glass-card p-5">
                    <h2 class="font-bold text-slate-800">{{ $category->name }}</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($category->items as $item)
                            @unless ($item->is_sold_out)
                                <button type="button"
                                        @click='add({!! json_encode(["id" => $item->id, "name" => $item->name, "price" => $item->price_paise]) !!})'
                                        class="glass-btn glass-btn-ghost flex-col !items-start !rounded-2xl p-4 text-left">
                                    <span class="font-semibold text-slate-700">{{ $item->name }}</span>
                                    @if ($item->description)
                                        <span class="mt-0.5 line-clamp-2 text-xs text-slate-400">{{ $item->description }}</span>
                                    @endif
                                    <span class="mt-2 font-bold text-brand-600">{{ number_format($item->price_paise / 100, 0) }}</span>
                                </button>
                            @else
                                <div class="glass-btn glass-btn-ghost flex-col !items-start !rounded-2xl p-4 text-left opacity-50">
                                    <span class="font-semibold text-slate-700">{{ $item->name }}</span>
                                    <span class="mt-2 rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">{{ __('Sold out') }}</span>
                                </div>
                            @endunless
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="glass-card p-8 text-center text-slate-400">
                    {{ __('No menu items available. Ask an owner to build the menu first.') }}
                    <div class="mt-4">
                        <a href="{{ route('admin.menu.index') }}" class="glass-btn glass-btn-ghost">{{ __('Go to menu') }}</a>
                    </div>
                </div>
            @endforelse

            @if ($looseItems->isNotEmpty())
                <div class="glass-card p-5">
                    <h2 class="font-bold text-slate-800">{{ __('Other items') }}</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($looseItems as $item)
                            @unless ($item->is_sold_out)
                                <button type="button"
                                        @click='add({!! json_encode(["id" => $item->id, "name" => $item->name, "price" => $item->price_paise]) !!})'
                                        class="glass-btn glass-btn-ghost flex-col !items-start !rounded-2xl p-4 text-left">
                                    <span class="font-semibold text-slate-700">{{ $item->name }}</span>
                                    <span class="mt-2 font-bold text-brand-600">{{ number_format($item->price_paise / 100, 0) }}</span>
                                </button>
                            @endunless
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="lg:sticky lg:top-24 lg:self-start">
            <form method="POST" action="{{ route('admin.pos.orders.store') }}" class="glass-card p-5">
                @csrf
                <h2 class="font-bold text-slate-800">{{ __('New order') }}</h2>

                <input type="hidden" name="type" :value="type">
                <input type="hidden" name="discount_paise" :value="discountPaise">

                <div class="mt-4 grid grid-cols-3 gap-2">
                    @foreach ($types as $typeOption)
                        <button type="button"
                                @click="type = '{{ $typeOption->value }}'"
                                :class="type === '{{ $typeOption->value }}' ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'bg-white/60 text-slate-600 border border-white/50'"
                                class="rounded-xl px-2 py-2 text-xs font-semibold transition">
                            {{ $typeOption->label() }}
                        </button>
                    @endforeach
                </div>

                <div class="mt-4 space-y-3">
                    <div x-show="type === 'dine_in'">
                        <x-input-label for="table_number" :value="__('Table number')" />
                        <x-text-input id="table_number" name="table_number" class="mt-1 block w-full" :value="old('table_number')" placeholder="e.g. 12" />
                    </div>
                    <div>
                        <x-input-label for="customer_name" :value="__('Customer name (optional)')" />
                        <x-text-input id="customer_name" name="customer_name" class="mt-1 block w-full" :value="old('customer_name')" />
                    </div>
                    <div>
                        <x-input-label for="order_notes" :value="__('Order notes (optional)')" />
                        <x-text-input id="order_notes" name="notes" class="mt-1 block w-full" :value="old('notes')" placeholder="e.g. less spicy" />
                    </div>
                    <div>
                        <x-input-label for="discount" :value="__('Discount')" />
                        <x-text-input id="discount" type="number" min="0" step="1" class="mt-1 block w-full"
                                      x-model.number="discountRupees" placeholder="0" />
                    </div>
                </div>

                <div class="mt-5 border-t border-white/40 pt-4">
                    <template x-if="cart.length === 0">
                        <p class="text-sm text-slate-400">{{ __('Tap items to add them to the order.') }}</p>
                    </template>

                    <ul class="space-y-3">
                        <template x-for="(line, index) in cart" :key="line.id">
                            <li class="rounded-xl bg-white/50 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-sm font-semibold text-slate-700" x-text="line.name"></span>
                                    <button type="button" @click="remove(index)" class="text-xs text-red-500 hover:underline">×</button>
                                </div>
                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="dec(index)" class="glass-btn glass-btn-ghost !h-7 !w-7 !p-0 text-sm">−</button>
                                        <span class="w-6 text-center text-sm font-bold text-slate-700" x-text="line.qty"></span>
                                        <button type="button" @click="inc(index)" class="glass-btn glass-btn-ghost !h-7 !w-7 !p-0 text-sm">+</button>
                                    </div>
                                    <span class="text-sm font-semibold text-slate-700" x-text="format(line.price * line.qty)"></span>
                                </div>
                                <div style="display:none">
                                    <input type="hidden" :name="`items[${index}][menu_item_id]`" :value="line.id">
                                    <input type="hidden" :name="`items[${index}][qty]`" :value="line.qty">
                                </div>
                            </li>
                        </template>
                    </ul>

                    <div class="mt-4 space-y-1 text-sm">
                        <div class="flex justify-between text-slate-500">
                            <span>{{ __('Subtotal') }}</span>
                            <span x-text="format(subtotal)"></span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>{{ __('Discount') }}</span>
                            <span x-text="'−' + format(discountPaise)"></span>
                        </div>
                        @if ($taxRate > 0)
                            <div class="flex justify-between text-slate-500">
                                <span>{{ __('Tax') }} ({{ $taxRate }}%)</span>
                                <span x-text="format(tax)"></span>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-white/40 pt-2 text-base font-bold text-slate-800">
                            <span>{{ __('Total') }}</span>
                            <span x-text="format(total)"></span>
                        </div>
                    </div>

                    <button type="submit" :disabled="cart.length === 0"
                            class="glass-btn glass-btn-primary mt-4 w-full justify-center py-3"
                            :class="cart.length === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                        {{ __('Create order') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function posApp() {
            return {
                cart: [],
                type: 'dine_in',
                discountRupees: 0,
                taxRate: {{ $taxRate }},
                taxMode: @json($taxMode),
                currency: @json($currency),

                get subtotal() {
                    return this.cart.reduce((sum, line) => sum + line.price * line.qty, 0);
                },
                get discountPaise() {
                    const value = Math.max(0, Math.round((this.discountRupees || 0) * 100));
                    return Math.min(value, this.subtotal);
                },
                get taxable() {
                    return this.subtotal - this.discountPaise;
                },
                get tax() {
                    if (this.taxRate <= 0 || this.taxable <= 0) return 0;
                    if (this.taxMode === 'exclusive') {
                        return Math.round(this.taxable * this.taxRate / 100);
                    }
                    return Math.round(this.taxable - this.taxable / (1 + this.taxRate / 100));
                },
                get total() {
                    if (this.taxRate <= 0) return this.taxable;
                    return this.taxMode === 'exclusive' ? this.taxable + this.tax : this.taxable;
                },

                add(item) {
                    const existing = this.cart.find(line => line.id === item.id);
                    if (existing) {
                        existing.qty += 1;
                    } else {
                        this.cart.push({ id: item.id, name: item.name, price: item.price, qty: 1 });
                    }
                },
                inc(index) { this.cart[index].qty += 1; },
                dec(index) {
                    if (this.cart[index].qty > 1) {
                        this.cart[index].qty -= 1;
                    } else {
                        this.remove(index);
                    }
                },
                remove(index) { this.cart.splice(index, 1); },
                format(paise) {
                    return (paise / 100).toLocaleString('{{ str_replace('_', '-', app()->getLocale()) }}', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2,
                    }) + ' ' + this.currency;
                },
            };
        }
    </script>
</x-admin-layout>
