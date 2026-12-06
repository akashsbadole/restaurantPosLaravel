<x-admin-layout :title="__('Settings')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" data-ajax class="glass-card max-w-3xl p-6">
            @csrf
            @method('PUT')

            <h2 class="font-bold text-black">{{ __('Restaurant profile') }}</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="restaurant_name" :value="__('Restaurant name')" />
                    <x-text-input id="restaurant_name" name="restaurant_name" class="mt-1 block w-full glass-input" :value="old('restaurant_name', $restaurant->name)" required />
                    <x-input-error :messages="$errors->get('restaurant_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="currency" :value="__('Currency (ISO 4217)')" />
                    <x-text-input id="currency" name="currency" class="mt-1 block w-full glass-input" :value="old('currency', $restaurant->currency)" maxlength="3" required />
                    <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="timezone" :value="__('Timezone')" />
                    <select id="timezone" name="timezone" class="mt-1 block w-full glass-input border-gray-300" required>
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $restaurant->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="tax_mode" :value="__('Tax mode')" />
                    <select id="tax_mode" name="tax_mode" class="mt-1 block w-full glass-input border-gray-300" required>
                        @foreach ($taxModes as $value => $label)
                            <option value="{{ $value }}" @selected(old('tax_mode', $restaurant->tax_mode) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('tax_mode')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="tax_rate" :value="__('Tax rate (%)')" />
                    <x-text-input id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" max="100" class="mt-1 block w-full glass-input" :value="old('tax_rate', $restaurant->setting('tax_rate'))" placeholder="0" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('Applied to POS orders. Leave empty for no tax.') }}</p>
                    <x-input-error :messages="$errors->get('tax_rate')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="tax_regime" :value="__('Tax regime')" />
                    <select id="tax_regime" name="tax_regime" class="mt-1 block w-full glass-input border-gray-300" required>
                        @foreach(['gst_intra' => __('GST intra-state (CGST + SGST)'), 'gst_inter' => __('GST inter-state (IGST)'), 'vat' => __('VAT'), 'none' => __('No tax')] as $value => $label)
                            <option value="{{ $value }}" @selected(old('tax_regime', $restaurant->setting('tax_regime')) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('tax_regime')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="gstin" :value="__('GSTIN')"/>
                    <x-text-input id="gstin" name="gstin" class="mt-1 block w-full glass-input" :value="old('gstin', $restaurant->setting('gstin'))" maxlength="15" placeholder="22ABCDE1234F1Z5" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('15-digit GSTIN. Example: 22ABCDE1234F1Z5') }}</p>
                    <x-input-error :messages="$errors->get('gstin')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="upi_id" :value="__('UPI ID (VPA)')"/>
                    <x-text-input id="upi_id" name="upi_id" class="mt-1 block w-full glass-input" :value="old('upi_id', $restaurant->setting('upi_id'))" placeholder="yourname@upi" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('e.g. restorantname@upi') }}</p>
                    <x-input-error :messages="$errors->get('upi_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="upi_name" :value="__('UPI Payee Name')"/>
                    <x-text-input id="upi_name" name="upi_name" class="mt-1 block w-full glass-input" :value="old('upi_name', $restaurant->setting('upi_name'))" placeholder="{{ $restaurant->name }}" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('Displayed on the receipt UPI QR') }}</p>
                    <x-input-error :messages="$errors->get('upi_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="receipt_address" :value="__('Receipt address')"/>
                    <x-text-input id="receipt_address" name="receipt_address" class="mt-1 block w-full glass-input" :value="old('receipt_address', $restaurant->setting('receipt_address'))" />
                    <x-input-error :messages="$errors->get('receipt_address')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="receipt_phone" :value="__('Receipt phone')"/>
                    <x-text-input id="receipt_phone" name="receipt_phone" class="mt-1 block w-full glass-input" :value="old('receipt_phone', $restaurant->setting('receipt_phone'))" placeholder="+919876543210" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('Displayed on the receipt') }}</p>
                    <x-input-error :messages="$errors->get('receipt_phone')" class="mt-2" />
                </div>
            </div>

            <h2 class="mt-8 font-bold text-black">{{ __('Guest orders') }}</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="whatsapp_number" :value="__('WhatsApp number (with country code)')" />
                    <x-text-input id="whatsapp_number" name="whatsapp_number" class="mt-1 block w-full glass-input" :value="old('whatsapp_number', $restaurant->setting('whatsapp_number'))" placeholder="+919876543210" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('The "Order on WhatsApp" button stays hidden until this is set.') }}</p>
                    <x-input-error :messages="$errors->get('whatsapp_number')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="receipt_footer" :value="__('Receipt footer')" />
                    <x-text-input id="receipt_footer" name="receipt_footer" class="mt-1 block w-full glass-input" :value="old('receipt_footer', $restaurant->setting('receipt_footer'))" />
                    <x-input-error :messages="$errors->get('receipt_footer')" class="mt-2" />
                </div>
            </div>

            <h2 class="mt-8 font-bold text-black">{{ __('Features') }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="online_ordering_enabled" value="1" class="rounded border-slate-300" @checked($restaurant->setting('online_ordering_enabled') === '1')>
                    {{ __('Enable online ordering (takeaway / delivery)') }}
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="require_shift" value="1" class="rounded border-slate-300" @checked($restaurant->setting('require_shift') === '1')>
                    {{ __('Require an open shift before POS orders') }}
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="recipe_deduction_enabled" value="1" class="rounded border-slate-300" @checked($restaurant->setting('recipe_deduction_enabled') === '1')>
                    {{ __('Deduct raw ingredients from recipes') }}
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="low_stock_whatsapp_digest" value="1" class="rounded border-slate-300" @checked($restaurant->setting('low_stock_whatsapp_digest') === '1')>
                    {{ __('Low-stock WhatsApp digest') }}
                </label>
                <div>
                    <x-input-label for="delivery_fee" :value="__('Delivery fee (online orders)')" />
                    <x-text-input id="delivery_fee" name="delivery_fee" type="number" min="0" step="0.01" class="mt-1 block w-full glass-input" :value="old('delivery_fee', number_format(((int) $restaurant->setting('delivery_fee_paise', 0)) / 100, 2, '.', ''))" />
                </div>
                <div>
                    <x-input-label for="loyalty_points_per_100_paise" :value="__('Loyalty points per ₹100 spent')" />
                    <x-text-input id="loyalty_points_per_100_paise" name="loyalty_points_per_100_paise" type="number" min="0" step="1" class="mt-1 block w-full glass-input" :value="old('loyalty_points_per_100_paise', $restaurant->setting('loyalty_points_per_100_paise', 1))" />
                </div>
                <div>
                    <x-input-label for="loyalty_redeem_rate_paise" :value="__('Paise off per redeemed point')" />
                    <x-text-input id="loyalty_redeem_rate_paise" name="loyalty_redeem_rate_paise" type="number" min="0" step="1" class="mt-1 block w-full glass-input" :value="old('loyalty_redeem_rate_paise', $restaurant->setting('loyalty_redeem_rate_paise', 10))" />
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <x-primary-button>{{ __('Save settings') }}</x-primary-button>
            </div>
        </form>

        <div class="glass-card max-w-3xl p-6">
            <h2 class="font-bold text-black">{{ __('Database backups') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Create and download a snapshot of your restaurant data.') }}</p>
            <a href="{{ route('admin.backups.index') }}" class="glass-btn glass-btn-blue mt-4 inline-flex !py-1.5 text-xs">{{ __('Manage backups') }}</a>
        </div>
    </div>
</x-admin-layout>
