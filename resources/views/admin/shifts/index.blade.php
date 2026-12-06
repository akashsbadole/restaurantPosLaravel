<x-admin-layout :title="__('Shifts & cash')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif

        @if ($openShift)
            <div class="glass-card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-black">{{ __('Open shift') }}</h2>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">{{ __('Open') }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('Opened') }}: {{ $openShift->opened_at?->format('d M Y H:i') }} · {{ __('Float') }}: ₹{{ number_format($openShift->opening_float_paise / 100, 2) }}</p>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <form method="POST" action="{{ route('admin.shifts.transaction', 'payout') }}" data-ajax class="flex items-end gap-2">
                            @csrf
                            <div class="flex-1">
                                <x-input-label for="payout_amount" :value="__('Cash payout')" />
                                <x-text-input id="payout_amount" name="amount" type="number" min="0.01" step="0.01" class="mt-1 block w-full glass-input" required />
                            </div>
                            <input type="hidden" name="method" value="cash">
                            <x-text-input name="note" placeholder="{{ __('Note') }}" class="mt-1 block w-32 glass-input" />
                            <button class="glass-btn glass-btn-blue !py-1.5 text-xs">{{ __('Pay out') }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.shifts.transaction', 'payin') }}" data-ajax class="flex items-end gap-2">
                            @csrf
                            <div class="flex-1">
                                <x-input-label for="payin_amount" :value="__('Cash pay-in')" />
                                <x-text-input id="payin_amount" name="amount" type="number" min="0.01" step="0.01" class="mt-1 block w-full glass-input" required />
                            </div>
                            <input type="hidden" name="method" value="cash">
                            <x-text-input name="note" placeholder="{{ __('Note') }}" class="mt-1 block w-32 glass-input" />
                            <button class="glass-btn glass-btn-blue !py-1.5 text-xs">{{ __('Pay in') }}</button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('admin.shifts.close') }}" data-ajax class="rounded-xl bg-slate-50 p-4">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-700">{{ __('Close shift') }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Expected cash') }}: ₹{{ number_format($openShift->opening_float_paise / 100, 2) }} + {{ __('cash sales') }} - {{ __('payouts') }}</p>
                        <div class="mt-2 flex items-end gap-2">
                            <div class="flex-1">
                                <x-input-label for="closing_counted" :value="__('Counted cash')" />
                                <x-text-input id="closing_counted" name="closing_counted" type="number" min="0" step="0.01" class="mt-1 block w-full glass-input" required />
                            </div>
                            <button class="glass-btn glass-btn-primary !py-1.5 text-xs">{{ __('Close') }}</button>
                        </div>
                    </form>
                </div>

                @if ($transactions->isNotEmpty())
                    <div class="mt-4">
                        <h3 class="text-sm font-semibold text-slate-700">{{ __('Transactions') }}</h3>
                        <table class="glass-table mt-2 w-full text-sm border border-slate-200 rounded-xl">
                            <thead><tr><th class="px-3 py-2 text-start">{{ __('Type') }}</th><th class="px-3 py-2 text-start">{{ __('Method') }}</th><th class="px-3 py-2 text-end">{{ __('Amount') }}</th></tr></thead>
                            <tbody>
                                @foreach ($transactions as $txn)
                                    <tr><td class="px-3 py-2">{{ ucfirst($txn->type) }}</td><td class="px-3 py-2">{{ strtoupper($txn->method) }}</td><td class="px-3 py-2 text-end">₹{{ number_format($txn->amount_paise / 100, 2) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @else
            <div class="glass-card max-w-md p-6">
                <h2 class="font-bold text-black">{{ __('Open a shift') }}</h2>
                <form method="POST" action="{{ route('admin.shifts.open') }}" data-ajax class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <x-input-label for="opening_float" :value="__('Opening float')" />
                        <x-text-input id="opening_float" name="opening_float" type="number" min="0" step="0.01" class="mt-1 block w-full glass-input" required />
                    </div>
                    <div>
                        <x-input-label for="shift_notes" :value="__('Notes')" />
                        <x-text-input id="shift_notes" name="notes" class="mt-1 block w-full glass-input" />
                    </div>
                    <button class="glass-btn glass-btn-primary w-full justify-center">{{ __('Open shift') }}</button>
                </form>
            </div>
        @endif

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Shift history') }}</h2>
            <table class="glass-table mt-4 w-full min-w-[640px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Opened') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Closed') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Expected') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Counted') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Difference') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shifts as $shift)
                        <tr>
                            <td class="px-3 py-2 text-slate-600">{{ $shift->opened_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $shift->closed_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="px-3 py-2 text-end text-slate-600">{{ $shift->expected_cash_paise !== null ? '₹'.number_format($shift->expected_cash_paise / 100, 2) : '-' }}</td>
                            <td class="px-3 py-2 text-end text-slate-600">{{ $shift->closing_counted_paise !== null ? '₹'.number_format($shift->closing_counted_paise / 100, 2) : '-' }}</td>
                            <td class="px-3 py-2 text-end {{ ($shift->difference_paise ?? 0) < 0 ? 'text-red-600' : (($shift->difference_paise ?? 0) > 0 ? 'text-emerald-600' : 'text-slate-600') }}">
                                {{ $shift->difference_paise !== null ? '₹'.number_format($shift->difference_paise / 100, 2) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">{{ __('No shifts yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $shifts->links() }}</div>
        </div>
    </div>
</x-admin-layout>