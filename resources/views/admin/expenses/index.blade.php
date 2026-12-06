<x-admin-layout :title="__('Expenses & Purchases')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-black">{{ __('Expenses & Purchases') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Track daily spending to see real profit.') }}</p>
            </div>
            <form method="GET" class="flex flex-wrap items-end gap-2">
                <div><label class="block text-xs text-slate-500 mb-1">{{ __('From') }}</label><input type="date" name="from" value="{{ $from }}" class="rounded-xl border-slate-200 text-sm"></div>
                <div><label class="block text-xs text-slate-500 mb-1">{{ __('To') }}</label><input type="date" name="to" value="{{ $to }}" class="rounded-xl border-slate-200 text-sm"></div>
                <button class="glass-btn glass-btn-primary">{{ __('Apply') }}</button>
            </form>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="glass-card p-5"><div class="text-xs uppercase tracking-wide text-slate-400">{{ __('Expenses') }}</div><div class="mt-2 text-2xl font-extrabold text-red-600">{{ number_format($totalExpenses/100,2) }} {{ $restaurant->currency }}</div></div>
            <div class="glass-card p-5"><div class="text-xs uppercase tracking-wide text-slate-400">{{ __('Purchases') }}</div><div class="mt-2 text-2xl font-extrabold text-amber-700">{{ number_format($totalPurchases/100,2) }} {{ $restaurant->currency }}</div></div>
            <div class="glass-card p-5"><div class="text-xs uppercase tracking-wide text-slate-400">{{ __('Total spend') }}</div><div class="mt-2 text-2xl font-extrabold">{{ number_format(($totalExpenses+$totalPurchases)/100,2) }} {{ $restaurant->currency }}</div></div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="glass-card p-6">
                <h2 class="font-bold text-black">{{ __('Add expense') }}</h2>
                <form method="POST" action="{{ route('admin.expenses.store') }}" data-ajax class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div><x-input-label for="ex_category" :value="__('Category')" /><x-text-input id="ex_category" name="category" class="mt-1 block w-full" placeholder="Rent / Salary / Gas" required /></div>
                    <div><x-input-label for="ex_vendor" :value="__('Vendor (optional)')" /><x-text-input id="ex_vendor" name="vendor_name" class="mt-1 block w-full" /></div>
                    <div><x-input-label for="ex_amount" :value="__('Amount')" /><x-text-input id="ex_amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" required /></div>
                    <div><x-input-label for="ex_date" :value="__('Date')" /><x-text-input id="ex_date" name="expense_date" type="date" :value="now()->toDateString()" class="mt-1 block w-full" required /></div>
                    <div><x-input-label for="ex_method" :value="__('Payment method')" /><select id="ex_method" name="payment_method" class="mt-1 block w-full rounded-xl border-slate-200 text-sm"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option></select></div>
                    <div><x-input-label for="ex_notes" :value="__('Notes')" /><x-text-input id="ex_notes" name="notes" class="mt-1 block w-full" /></div>
                    <div class="sm:col-span-2"><button class="glass-btn glass-btn-primary">{{ __('Save expense') }}</button></div>
                </form>
            </div>

            <div class="glass-card p-6">
                <h2 class="font-bold text-black">{{ __('Add purchase') }}</h2>
                <form method="POST" action="{{ route('admin.purchases.store') }}" data-ajax class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div><x-input-label for="pu_item" :value="__('Item')" /><x-text-input id="pu_item" name="item_name" class="mt-1 block w-full" placeholder="Vegetables / Oil" required /></div>
                    <div><x-input-label for="pu_supplier" :value="__('Supplier (optional)')" /><x-text-input id="pu_supplier" name="supplier_name" class="mt-1 block w-full" /></div>
                    <div><x-input-label for="pu_qty" :value="__('Quantity')" /><x-text-input id="pu_qty" name="quantity" type="number" step="0.01" min="0.01" value="1" class="mt-1 block w-full" required /></div>
                    <div><x-input-label for="pu_unit" :value="__('Unit')" /><x-text-input id="pu_unit" name="unit" class="mt-1 block w-full" placeholder="kg / pcs / ltr" /></div>
                    <div><x-input-label for="pu_amount" :value="__('Total amount')" /><x-text-input id="pu_amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" required /></div>
                    <div><x-input-label for="pu_date" :value="__('Date')" /><x-text-input id="pu_date" name="purchase_date" type="date" :value="now()->toDateString()" class="mt-1 block w-full" required /></div>
                    <div><x-input-label for="pu_method" :value="__('Payment method')" /><select id="pu_method" name="payment_method" class="mt-1 block w-full rounded-xl border-slate-200 text-sm"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option></select></div>
                    <div><x-input-label for="pu_notes" :value="__('Notes')" /><x-text-input id="pu_notes" name="notes" class="mt-1 block w-full" /></div>
                    <div class="sm:col-span-2"><button class="glass-btn glass-btn-primary">{{ __('Save purchase') }}</button></div>
                </form>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="glass-card p-5 overflow-x-auto">
                <h2 class="font-bold text-black mb-3">{{ __('Recent expenses') }}</h2>
                <table class="glass-table w-full min-w-[520px] text-sm border border-slate-200 rounded-xl">
                    <thead><tr><th class="px-3 py-2 text-start">Date</th><th class="px-3 py-2 text-start">Category</th><th class="px-3 py-2 text-start">Method</th><th class="px-3 py-2 text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($expenses as $e)
                            <tr><td class="px-3 py-2">{{ $e->expense_date?->format('d M') }}</td><td class="px-3 py-2">{{ $e->category }}@if($e->vendor_name)<div class="text-xs text-slate-400">{{ $e->vendor_name }}</div>@endif</td><td class="px-3 py-2">{{ strtoupper($e->payment_method) }}</td><td class="px-3 py-2 text-end font-semibold">{{ number_format($e->amount_paise/100,2) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('No expenses.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-3">{{ $expenses->links() }}</div>
            </div>
            <div class="glass-card p-5 overflow-x-auto">
                <h2 class="font-bold text-black mb-3">{{ __('Recent purchases') }}</h2>
                <table class="glass-table w-full min-w-[520px] text-sm border border-slate-200 rounded-xl">
                    <thead><tr><th class="px-3 py-2 text-start">Date</th><th class="px-3 py-2 text-start">Item</th><th class="px-3 py-2 text-start">Qty</th><th class="px-3 py-2 text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($purchases as $p)
                            <tr><td class="px-3 py-2">{{ $p->purchase_date?->format('d M') }}</td><td class="px-3 py-2">{{ $p->item_name }}@if($p->supplier_name)<div class="text-xs text-slate-400">{{ $p->supplier_name }}</div>@endif</td><td class="px-3 py-2">{{ rtrim(rtrim(number_format((float)$p->quantity,2,'.',''), '0'), '.') }} {{ $p->unit }}</td><td class="px-3 py-2 text-end font-semibold">{{ number_format($p->total_paise/100,2) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('No purchases.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-3">{{ $purchases->links() }}</div>
            </div>
        </div>
    </div>
</x-admin-layout>
