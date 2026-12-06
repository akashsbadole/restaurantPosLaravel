<x-admin-layout :title="__('Point of Sale')">
    <div x-data="posApp()" x-init="init(); syncPayment(); $nextTick(() => $refs.productSearch?.focus())" class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_440px]">
        <div class="space-y-3">
            @if (session('status'))
                <div class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="glass-card p-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="min-w-0 flex-1">
                        <label for="pos-product-search" class="sr-only">{{ __('Search products') }}</label>
                        <input id="pos-product-search" x-ref="productSearch" x-model="query" type="search" autocomplete="off"
                               @keydown.enter.prevent="addFirstVisible()" @keydown.escape="query=''; $refs.productSearch.focus()"
                               placeholder="{{ __('Search product... (Enter to add first match)') }}"
                               class="block w-full rounded-lg border-slate-200 px-3 py-2 text-sm focus:border-brand-400 focus:ring-brand-400" />
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-slate-500">
                        <a href="{{ route('admin.orders.index') }}" class="font-semibold text-brand-600 hover:underline">{{ __('Orders') }}</a>
                        <a href="{{ route('admin.kitchen.index') }}" class="font-semibold text-brand-600 hover:underline">{{ __('Kitchen') }}</a>
                        <span class="hidden sm:inline">{{ __('Tab + Enter to add/pay') }}</span>
                    </div>
                </div>
            </div>

            @forelse ($categories as $category)
                <div class="glass-card p-3" x-show="categoryHasMatch({{ $category->id }})">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-black">{{ $category->name }}</h2>
                        <span class="text-[10px] text-slate-400">{{ $category->items->count() }}</span>
                    </div>
                    <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5 2xl:grid-cols-6">
                        @foreach ($category->items as $item)
                            @php($payload = ['id' => $item->id, 'name' => $item->name, 'price' => $item->price_paise, 'modifiers' => $item->modifierGroups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name, 'min_select' => $g->min_select, 'max_select' => $g->max_select, 'options' => $g->options->map(fn ($o) => ['id' => $o->id, 'name' => $o->name, 'price' => $o->price_paise])->values()])->values()])
                            @unless ($item->is_sold_out)
                                <button type="button" data-pos-item data-category="{{ $category->id }}" data-name="{{ e(\Illuminate\Support\Str::lower($item->name)) }}"
                                        x-show="matches(@js($item->name))"
                                        @click='add(@json($payload))'
                                        @keydown.enter.prevent='add(@json($payload))'
                                        class="overflow-hidden rounded-lg border border-slate-200 bg-white text-left transition hover:border-brand-300 hover:shadow-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                                    <div class="h-20 bg-slate-100 sm:h-24">
                                        @if ($item->image_path)
                                            <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->name }}" class="h-full w-full object-cover" loading="lazy">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center text-[9px] font-semibold tracking-wide text-slate-400">NO IMAGE</div>
                                        @endif
                                    </div>
                                    <div class="p-1.5">
                                        <div class="line-clamp-2 min-h-[1.75rem] text-[11px] font-semibold leading-4 text-slate-700">{{ $item->name }}</div>
                                        <div class="mt-1 flex items-center justify-between gap-1">
                                            <span class="text-[11px] font-bold text-brand-600">{{ number_format($item->price_paise / 100, 0) }} {{ $currency }}</span>
                                            <span class="rounded bg-brand-50 px-1 py-0.5 text-[9px] font-semibold text-brand-700">{{ __('Add') }}</span>
                                        </div>
                                    </div>
                                </button>
                            @else
                                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white opacity-60" data-pos-item data-category="{{ $category->id }}" data-name="{{ e(\Illuminate\Support\Str::lower($item->name)) }}" x-show="matches(@js($item->name))">
                                    <div class="h-20 bg-slate-100 sm:h-24">
                                        @if ($item->image_path)
                                            <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->name }}" class="h-full w-full object-cover grayscale" loading="lazy">
                                        @endif
                                    </div>
                                    <div class="p-1.5">
                                        <div class="line-clamp-2 min-h-[1.75rem] text-[11px] font-semibold leading-4 text-slate-700">{{ $item->name }}</div>
                                        <span class="mt-1 inline-flex rounded-full bg-red-100 px-1.5 py-0.5 text-[9px] font-semibold text-red-700">{{ __('Sold out') }}</span>
                                    </div>
                                </div>
                            @endunless
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="glass-card p-6 text-center text-sm text-slate-400">
                    {{ __('No menu items available. Ask an owner to build the menu first.') }}
                    <div class="mt-3">
                        <a href="{{ route('admin.menu.index') }}" class="glass-btn glass-btn-ghost !py-1.5 text-xs">{{ __('Go to menu') }}</a>
                    </div>
                </div>
            @endforelse

            @if ($looseItems->isNotEmpty())
                <div class="glass-card p-3" x-show="!query || @js($looseItems->pluck('name')->map(fn($n)=>Str::lower($n))->values()).some(n => n.includes(query.toLowerCase()))">
                    <h2 class="text-sm font-bold text-black">{{ __('Other items') }}</h2>
                    <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5 2xl:grid-cols-6">
                        @foreach ($looseItems as $item)
                            @php($payload = ['id' => $item->id, 'name' => $item->name, 'price' => $item->price_paise, 'modifiers' => $item->modifierGroups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name, 'min_select' => $g->min_select, 'max_select' => $g->max_select, 'options' => $g->options->map(fn ($o) => ['id' => $o->id, 'name' => $o->name, 'price' => $o->price_paise])->values()])->values()])
                            @unless ($item->is_sold_out)
                                <button type="button" data-pos-item data-category="loose" data-name="{{ e(\Illuminate\Support\Str::lower($item->name)) }}"
                                        x-show="matches(@js($item->name))"
                                        @click='add(@json($payload))'
                                        @keydown.enter.prevent='add(@json($payload))'
                                        class="overflow-hidden rounded-lg border border-slate-200 bg-white text-left transition hover:border-brand-300 hover:shadow-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                                    <div class="h-20 bg-slate-100 sm:h-24">
                                        @if ($item->image_path)
                                            <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->name }}" class="h-full w-full object-cover" loading="lazy">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center text-[9px] font-semibold tracking-wide text-slate-400">NO IMAGE</div>
                                        @endif
                                    </div>
                                    <div class="p-1.5">
                                        <div class="line-clamp-2 min-h-[1.75rem] text-[11px] font-semibold leading-4 text-slate-700">{{ $item->name }}</div>
                                        <div class="mt-1 flex items-center justify-between gap-1">
                                            <span class="text-[11px] font-bold text-brand-600">{{ number_format($item->price_paise / 100, 0) }} {{ $currency }}</span>
                                            <span class="rounded bg-brand-50 px-1 py-0.5 text-[9px] font-semibold text-brand-700">{{ __('Add') }}</span>
                                        </div>
                                    </div>
                                </button>
                            @endunless
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="xl:sticky xl:top-20 xl:self-start">
            <form method="POST" action="{{ route('admin.pos.orders.store') }}" class="glass-card p-3 sm:p-4"
                  @submit.prevent="submitOrder($event)">
                @csrf
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-black">{{ __('New order') }}</h2>
                    <span class="text-[10px] text-slate-400" x-text="cart.length + ' {{ __('items') }}'"></span>
                    <span class="text-[10px] font-semibold text-amber-600" x-show="syncStatus" x-text="syncStatus"></span>
                </div>

                <input type="hidden" name="type" :value="type">
                <input type="hidden" name="discount_paise" :value="discountPaise">

                <div class="mt-3 grid grid-cols-3 gap-1.5">
                    @foreach ($types as $typeOption)
                        <button type="button"
                                @click="type = '{{ $typeOption->value }}'"
                                :class="type === '{{ $typeOption->value }}' ? 'bg-blue-600 text-white border border-blue-600 shadow' : 'bg-white/70 text-slate-600 border border-slate-200'"
                                class="rounded-lg px-2 py-1.5 text-[11px] font-semibold transition">
                            {{ $typeOption->label() }}
                        </button>
                    @endforeach
                </div>

                <div class="mt-3 space-y-2">
                    <div x-show="type === 'dine_in'" class="grid grid-cols-2 gap-2">
                        <div>
                            <x-input-label for="dining_table_id" :value="__('Table')" class="!text-[11px]" />
                            <select id="dining_table_id" name="dining_table_id" x-model="selectedTableId" @change="syncTable()" class="mt-1 block w-full rounded-lg border-slate-200 px-2 py-1.5 text-xs">
                                <option value="">{{ __('Select') }}</option>
                                @foreach ($tables as $table)
                                    <option value="{{ $table->id }}" data-name="{{ $table->name }}" data-waiter="{{ $table->waiter?->name ?? '' }}">{{ $table->name }} @if($table->waiter) - {{ $table->waiter->name }} @endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="table_number" :value="__('Table no.')" class="!text-[11px]" />
                            <x-text-input id="table_number" name="table_number" class="mt-1 block w-full !py-1.5 !text-xs" :value="old('table_number')" x-model="tableNumber" placeholder="12" />
                        </div>
                        <p class="col-span-2 -mt-1 text-[10px] text-slate-500" x-show="selectedWaiterName">{{ __('Waiter:') }} <span class="font-medium" x-text="selectedWaiterName"></span></p>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <x-input-label for="customer_name" :value="__('Customer')" class="!text-[11px]" />
                            <x-text-input id="customer_name" name="customer_name" class="mt-1 block w-full !py-1.5 !text-xs" :value="old('customer_name')" />
                        </div>
                        <div>
                            <x-input-label for="customer_phone" :value="__('Phone')" class="!text-[11px]" />
                            <x-text-input id="customer_phone" name="customer_phone" class="mt-1 block w-full !py-1.5 !text-xs" :value="old('customer_phone')" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <x-input-label for="order_notes" :value="__('Notes')" class="!text-[11px]" />
                            <x-text-input id="order_notes" name="notes" class="mt-1 block w-full !py-1.5 !text-xs" :value="old('notes')" placeholder="less spicy" />
                        </div>
                        <div>
                            <x-input-label for="discount" :value="__('Discount')" class="!text-[11px]" />
                            <x-text-input id="discount" type="number" min="0" step="1" class="mt-1 block w-full !py-1.5 !text-xs"
                                          x-model.number="discountRupees" @input="if(paymentStatus==='paid') syncPayment()" placeholder="0" />
                        </div>
                    </div>
                    <div>
                        <x-input-label for="discount_reason" :value="__('Discount reason')" class="!text-[11px]" />
                        <x-text-input id="discount_reason" name="discount_reason" class="mt-1 block w-full !py-1.5 !text-xs" :value="old('discount_reason')" placeholder="optional" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <x-input-label for="payment_method" :value="__('Payment')" class="!text-[11px]" />
                            <select id="payment_method" name="payment_method" x-model="paymentMethod" class="mt-1 block w-full rounded-lg border-slate-200 px-2 py-1.5 text-xs">
                                <option value="cash">{{ __('Cash') }}</option>
                                <option value="upi">{{ __('UPI') }}</option>
                                <option value="card">{{ __('Card') }}</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="payment_status" :value="__('Status')" class="!text-[11px]" />
                            <select id="payment_status" name="payment_status" x-model="paymentStatus" @change="syncPayment()" class="mt-1 block w-full rounded-lg border-slate-200 px-2 py-1.5 text-xs">
                                <option value="paid">{{ __('Paid') }}</option>
                                <option value="partial">{{ __('Partial / Due') }}</option>
                                <option value="unpaid">{{ __('Unpaid') }}</option>
                            </select>
                        </div>
                    </div>
                    <div x-show="paymentStatus !== 'unpaid'">
                        <x-input-label for="paid_amount" :value="__('Amount received')" class="!text-[11px]" />
                        <x-text-input id="paid_amount" type="number" min="0" step="0.01" class="mt-1 block w-full !py-1.5 !text-xs"
                                      x-model.number="paidRupees" x-bind:readonly="paymentStatus === 'paid'" />
                        <input type="hidden" name="paid_paise" :value="paymentStatus === 'unpaid' ? 0 : paidPaise">
                        <div class="mt-1 flex justify-between gap-2 text-[10px]">
                            <span class="text-amber-600" x-show="duePaise > 0">{{ __('Due:') }} <span class="font-semibold" x-text="format(duePaise)"></span></span>
                            <span class="text-emerald-600" x-show="paymentMethod === 'cash' && changePaise > 0">{{ __('Change:') }} <span class="font-semibold" x-text="format(changePaise)"></span></span>
                        </div>
                    </div>
                    <input type="hidden" name="paid_paise" :value="paymentStatus === 'unpaid' ? 0 : paidPaise" x-show="paymentStatus === 'unpaid'">
                </div>

                <div class="mt-3 border-t border-slate-200 pt-3">
                    <template x-if="cart.length === 0">
                        <p class="rounded-lg bg-slate-50 px-3 py-4 text-center text-xs text-slate-400">{{ __('Tap items to add them.') }}</p>
                    </template>

                    <ul class="max-h-56 space-y-2 overflow-auto pr-1">
                        <template x-for="(line, index) in cart" :key="line.id">
                            <li class="rounded-lg bg-slate-50 p-2 ring-1 ring-slate-100">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-xs font-semibold leading-4 text-slate-700" x-text="line.name"></span>
                                    <button type="button" @click="remove(index); if(paymentStatus==='paid') syncPayment()" class="text-[10px] font-semibold text-red-500">X</button>
                                </div>
                                <div x-show="line.modifiers && line.modifiers.length" class="text-[10px] text-slate-500" x-text="(line.modifiers || []).map(m => m.name).join(', ')"></div>
                                <div class="mt-1.5 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="dec(index); if(paymentStatus==='paid') syncPayment()" class="h-6 w-6 rounded-md border border-slate-200 bg-white text-xs font-bold">-</button>
                                        <span class="w-5 text-center text-xs font-bold text-slate-700" x-text="line.qty"></span>
                                        <button type="button" @click="inc(index); if(paymentStatus==='paid') syncPayment()" class="h-6 w-6 rounded-md border border-slate-200 bg-white text-xs font-bold">+</button>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-700" x-text="format(line.price * line.qty)"></span>
                                </div>
                                <div style="display:none">
                                    <input type="hidden" :name="`items[${index}][menu_item_id]`" :value="line.id">
                                    <input type="hidden" :name="`items[${index}][qty]`" :value="line.qty">
                                    <template x-for="m in (line.modifiers || [])" :key="m.id">
                                        <input type="hidden" :name="`items[${index}][modifiers][]`" :value="m.id">
                                    </template>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <div class="mt-3 space-y-1 text-xs">
                        <div class="flex justify-between text-slate-500"><span>{{ __('Subtotal') }}</span><span x-text="format(subtotal)"></span></div>
                        <div class="flex justify-between text-slate-500"><span>{{ __('Discount') }}</span><span x-text="discountPaise > 0 ? ('-' + format(discountPaise)) : format(0)"></span></div>
                        @if ($taxRate > 0)
                            <div class="flex justify-between text-slate-500"><span>{{ __('Tax') }} ({{ $taxRate }}%)</span><span x-text="format(tax)"></span></div>
                        @endif
                        <div class="flex justify-between border-t border-slate-200 pt-1.5 text-sm font-bold text-black"><span>{{ __('Total') }}</span><span x-text="format(total)"></span></div>
                        <div class="flex justify-between text-slate-500"><span>{{ __('Received') }}</span><span x-text="format(receivedPaise)"></span></div>
                        <div class="flex justify-between" :class="duePaise > 0 ? 'text-amber-600 font-semibold' : 'text-emerald-600'">
                            <span x-text="duePaise > 0 ? '{{ __('Due') }}' : '{{ __('Change') }}'"></span>
                            <span x-text="format(duePaise > 0 ? duePaise : changePaise)"></span>
                        </div>
                    </div>

                    <button type="submit" :disabled="cart.length === 0"
                            class="glass-btn glass-btn-primary border border-slate-300 mt-3 w-full justify-center !py-2.5 text-sm"
                            :class="cart.length === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                        {{ __('Create order') }}
                    </button>
                    <button type="button" @click="holdOrder()" :disabled="cart.length === 0"
                            class="glass-btn glass-btn-blue border border-slate-300 mt-2 w-full justify-center !py-2 text-xs"
                            :class="cart.length === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                        {{ __('Hold / park order') }}
                    </button>
                </div>
            </form>

            <div class="glass-card p-3" x-show="held.length">
                <h3 class="text-xs font-bold text-slate-700">{{ __('Held orders') }} (<span x-text="held.length"></span>)</h3>
                <ul class="mt-2 space-y-2">
                    <template x-for="(h, i) in held" :key="i">
                        <li class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 p-2 text-xs">
                            <span class="truncate" x-text="(h.type || 'dine_in') + ' · ' + (h.cart?.length || 0) + ' items'"></span>
                            <div class="flex gap-1">
                                <button type="button" @click="resumeHold(i)" class="glass-btn glass-btn-primary !py-0.5 !px-2 text-[10px]">{{ __('Resume') }}</button>
                                <button type="button" @click="removeHold(i)" class="text-[10px] text-red-500">X</button>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <div x-show="picker" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @click.self="closePicker()">
            <div class="max-h-[80vh] w-full overflow-auto rounded-t-2xl bg-white p-4 sm:max-w-md sm:rounded-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-black" x-text="picker?.item?.name"></h3>
                    <button type="button" @click="closePicker()" class="text-slate-400 hover:text-slate-600">&#10005;</button>
                </div>
                <template x-for="group in (picker?.groups || [])" :key="group.id">
                    <div class="mt-3">
                        <div class="text-xs font-semibold text-slate-600" x-text="`${group.name} (${group.min_select}-${group.max_select})`"></div>
                        <div class="mt-1 space-y-1">
                            <template x-for="opt in group.options" :key="opt.id">
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" class="rounded border-slate-300" :checked="isChecked(group.id, opt.id)" @change="toggleOption(group, opt)">
                                    <span x-text="opt.name"></span>
                                    <span class="text-xs text-slate-400" x-text="'+' + format(opt.price)"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                </template>
                <button type="button" @click="confirmPicker()" class="glass-btn glass-btn-primary mt-4 w-full justify-center">{{ __('Add to order') }}</button>
            </div>
        </div>
    </div>

    <script>
        function posApp() {
            return {
                cart: [],
                picker: null,
                clientUuid: (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()),
                syncStatus: '',
                held: JSON.parse(localStorage.getItem('pos-held') || '[]'),
                query: '',
                type: 'dine_in',
                discountRupees: 0,
                taxRate: {{ $taxRate }},
                taxMode: @json($taxMode),
                currency: @json($currency),
                selectedTableId: '',
                tableNumber: @json(old('table_number','')),
                selectedWaiterName: '',
                paymentMethod: @json(old('payment_method','cash')),
                paymentStatus: @json(old('payment_status','paid')),
                paidRupees: 0,

                get subtotal() { return this.cart.reduce((sum, line) => sum + line.price * line.qty, 0); },
                get discountPaise() { const value = Math.max(0, Math.round((this.discountRupees || 0) * 100)); return Math.min(value, this.subtotal); },
                get taxable() { return this.subtotal - this.discountPaise; },
                get tax() {
                    if (this.taxRate <= 0 || this.taxable <= 0) return 0;
                    if (this.taxMode === 'exclusive') return Math.round(this.taxable * this.taxRate / 100);
                    return Math.round(this.taxable - this.taxable / (1 + this.taxRate / 100));
                },
                get total() { if (this.taxRate <= 0) return this.taxable; return this.taxMode === 'exclusive' ? this.taxable + this.tax : this.taxable; },
                get paidPaise() {
                    if (this.paymentStatus === 'unpaid') return 0;
                    if (this.paymentStatus === 'paid') return this.total;
                    return Math.min(Math.max(0, Math.round((this.paidRupees || 0) * 100)), this.total);
                },
                get receivedPaise() { return this.paidPaise; },
                get duePaise() { return Math.max(this.total - this.paidPaise, 0); },
                get changePaise() { return Math.max(this.paidPaise - this.total, 0); },

                matches(name) {
                    const q = (this.query || '').trim().toLowerCase();
                    return !q || String(name).toLowerCase().includes(q);
                },
                categoryHasMatch(categoryId) {
                    const q = (this.query || '').trim().toLowerCase();
                    if (!q) return true;
                    return [...this.$root.querySelectorAll(`[data-pos-item][data-category="${categoryId}"]`)]
                        .some(el => (el.dataset.name || '').includes(q));
                },
                addFirstVisible() {
                    const q = (this.query || '').trim().toLowerCase();
                    const btn = [...this.$root.querySelectorAll('button[data-pos-item]')]
                        .find(el => this.isVisible(el) && (!q || (el.dataset.name || '').includes(q)));
                    if (btn) btn.click();
                },
                isVisible(el) {
                    return !!(el && (el.offsetParent || el.getClientRects().length));
                },

                syncTable() {
                    const sel = document.getElementById('dining_table_id');
                    const opt = sel?.selectedOptions?.[0];
                    this.selectedWaiterName = opt?.dataset?.waiter || '';
                    if (opt?.dataset?.name) this.tableNumber = opt.dataset.name;
                    if (!this.selectedTableId) this.selectedWaiterName = '';
                },
                syncPayment() {
                    if (this.paymentStatus === 'paid') this.paidRupees = this.total / 100;
                    if (this.paymentStatus === 'unpaid') this.paidRupees = 0;
                },
                init() {
                    try {
                        const saved = localStorage.getItem('pos-cart');
                        if (saved) this.cart = JSON.parse(saved);
                    } catch (e) {}
                    this.$watch('cart', (value) => {
                        try { localStorage.setItem('pos-cart', JSON.stringify(value)); } catch (e) {}
                    });
                    window.addEventListener('pos:online', () => this.flushQueue());
                    if (!navigator.onLine) this.syncStatus = 'offline';
                },
                async flushQueue() {
                    if (!window.posQueue) return;
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    const sent = await window.posQueue.flush(@json(route('admin.pos.orders.store')), csrf);
                    this.syncStatus = sent > 0 ? ('synced ' + sent) : (window.posQueue.size() > 0 ? 'pending' : 'online');
                    if (sent > 0) this.clientUuid = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now());
                },
                add(item) {
                    if (item.modifiers && item.modifiers.length) {
                        const selections = {};
                        item.modifiers.forEach(g => { selections[g.id] = []; });
                        this.picker = { item, groups: item.modifiers, selections };
                        return;
                    }
                    this.pushLine(item, []);
                },
                pushLine(item, modifiers) {
                    const extra = modifiers.reduce((sum, m) => sum + m.price, 0);
                    const price = item.price + extra;
                    const sig = item.id + '|' + modifiers.map(m => m.id).sort().join(',');
                    const existing = this.cart.find(line => line.sig === sig);
                    if (existing) existing.qty += 1;
                    else this.cart.push({ id: item.id, name: item.name, price, qty: 1, modifiers, sig });
                    this.syncPayment();
                },
                isChecked(groupId, optionId) {
                    return (this.picker?.selections?.[groupId] || []).includes(optionId);
                },
                toggleOption(group, opt) {
                    const list = this.picker.selections[group.id] || [];
                    if (list.includes(opt.id)) {
                        this.picker.selections[group.id] = list.filter(id => id !== opt.id);
                    } else {
                        const next = list.concat(opt.id);
                        if (group.max_select && next.length > group.max_select) next.shift();
                        this.picker.selections[group.id] = next;
                    }
                },
                confirmPicker() {
                    if (!this.picker) return;
                    const modifiers = [];
                    this.picker.groups.forEach(g => {
                        (this.picker.selections[g.id] || []).forEach(id => {
                            const opt = g.options.find(o => o.id === id);
                            if (opt) modifiers.push({ id: opt.id, name: opt.name, price: opt.price });
                        });
                    });
                    this.pushLine(this.picker.item, modifiers);
                    this.closePicker();
                },
                closePicker() { this.picker = null; },
                holdOrder() {
                    if (!this.cart.length) return;
                    this.held.push({
                        cart: this.cart.map(l => ({...l})),
                        type: this.type,
                        selectedTableId: this.selectedTableId,
                        tableNumber: this.tableNumber,
                        discountRupees: this.discountRupees,
                        paymentMethod: this.paymentMethod,
                        paymentStatus: this.paymentStatus,
                    });
                    localStorage.setItem('pos-held', JSON.stringify(this.held));
                    this.cart = [];
                    this.discountRupees = 0;
                    this.syncPayment();
                },
                resumeHold(i) {
                    const h = this.held[i];
                    if (!h) return;
                    this.cart = (h.cart || []).map(l => ({...l}));
                    this.type = h.type || 'dine_in';
                    this.selectedTableId = h.selectedTableId || '';
                    this.tableNumber = h.tableNumber || '';
                    this.discountRupees = h.discountRupees || 0;
                    this.paymentMethod = h.paymentMethod || 'cash';
                    this.paymentStatus = h.paymentStatus || 'paid';
                    this.syncPayment();
                    this.removeHold(i);
                },
                removeHold(i) {
                    this.held.splice(i, 1);
                    localStorage.setItem('pos-held', JSON.stringify(this.held));
                },
                inc(index) { this.cart[index].qty += 1; },
                dec(index) { if (this.cart[index].qty > 1) this.cart[index].qty -= 1; else this.remove(index); },
                remove(index) { this.cart.splice(index, 1); },
                buildPayload(form) {
                    const fd = new FormData(form);
                    const payload = {
                        client_uuid: this.clientUuid,
                        type: this.type,
                        discount_paise: this.discountPaise,
                        payment_method: this.paymentMethod,
                        payment_status: this.paymentStatus,
                        paid_paise: this.paidPaise,
                        items: this.cart.map(l => ({ menu_item_id: l.id, qty: l.qty, modifiers: (l.modifiers || []).map(m => m.id) })),
                    };
                    ['dining_table_id', 'table_number', 'customer_name', 'customer_phone', 'notes', 'discount_reason', 'redeem_points'].forEach(k => {
                        const v = fd.get(k);
                        if (v) payload[k] = v;
                    });
                    return payload;
                },
                async submitOrder(event) {
                    const form = event.target;
                    const button = form.querySelector('button[type="submit"]');
                    if (button) button.disabled = true;
                    try {
                        if (!navigator.onLine) {
                            if (window.posQueue) window.posQueue.enqueue(this.buildPayload(form));
                            this.syncStatus = 'queued offline';
                            this.cart = [];
                            this.discountRupees = 0;
                            this.syncPayment();
                            try { localStorage.setItem('pos-cart', '[]'); } catch (e) {}
                            this.clientUuid = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now());
                            if (button) button.disabled = false;
                            return;
                        }
                        const data = await api.post(@json(route('admin.pos.orders.store')), new FormData(form));
                        this.cart = [];
                        this.discountRupees = 0;
                        this.syncPayment();
                        try { localStorage.setItem('pos-cart', '[]'); } catch (e) {}
                        window.location.href = data?.redirect_url || @json(route('admin.orders.index'));
                    } catch (error) {
                        if (button) button.disabled = false;
                    }
                },
                format(paise) {
                    return (paise / 100).toLocaleString('{{ str_replace('_', '-', app()->getLocale()) }}', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' {{ $currency }}';
                },
            };
        }
    </script>
</x-admin-layout>
