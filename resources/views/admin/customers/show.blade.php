<x-admin-layout :title="$customer->name">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="glass-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-black">{{ $customer->name }}</h2>
                    <p class="text-sm text-slate-500">{{ $customer->phone }} @if ($customer->email) · {{ $customer->email }} @endif</p>
                </div>
                <div class="text-end text-sm">
                    <div class="font-semibold text-black">{{ $customer->loyalty_points }} {{ __('points') }}</div>
                    <div class="text-slate-500">{{ __('Spent') }}: ₹{{ number_format($customer->total_spent_paise / 100, 0) }} · {{ __('Visits') }}: {{ $customer->visits }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.customers.update', $customer) }}" data-ajax class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full glass-input" :value="old('name', $customer->name)" required />
                </div>
                <div>
                    <x-input-label for="phone" :value="__('Phone')" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full glass-input" :value="old('phone', $customer->phone)" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full glass-input" :value="old('email', $customer->email)" />
                </div>
                <div>
                    <x-input-label for="address" :value="__('Address')" />
                    <x-text-input id="address" name="address" class="mt-1 block w-full glass-input" :value="old('address', $customer->address)" />
                </div>
                <div class="sm:col-span-2 flex items-end">
                    <x-primary-button>{{ __('Update') }}</x-primary-button>
                </div>
            </form>
        </div>

        @if($totalDuePaise > 0)
            <div class="glass-card p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-black">{{ __('Due / Udhaar') }}</h2>
                        <p class="text-sm text-slate-500">{{ __('Total pending across :count order(s).', ['count' => $dueOrders->count()]) }}</p>
                    </div>
                    <div class="text-end">
                        <div class="font-bold text-black text-lg">₹{{ number_format($totalDuePaise / 100, 0) }}</div>
                    </div>
                </div>
                <div class="mt-4">
                    <form method="POST" action="{{ route('admin.customers.remind', $customer) }}">
                        @csrf
                        <x-primary-button>{{ __('Send WhatsApp reminder') }}</x-primary-button>
                    </form>
                </div>
            </div>
        @endif

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Order history') }}</h2>
            <table class="glass-table mt-4 w-full min-w-[560px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Code') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Date') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customer->orders as $order)
                        <tr>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-slate-700 hover:underline">{{ $order->code }}</a>
                            </td>
                            <td class="px-3 py-3 text-slate-500">{{ $order->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $order->status->label() }}</td>
                            <td class="px-3 py-3 text-end text-slate-500">
                                ₹{{ number_format($order->total_paise / 100, 0) }}
                                @if($order->due_paise > 0)
                                    <br><span class="text-xs text-orange-600 font-medium">{{ __('Due') }}: ₹{{ number_format($order->due_paise / 100, 0) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('No orders yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Loyalty activity') }}</h2>
            <table class="glass-table mt-4 w-full min-w-[420px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Date') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Type') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Points') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customer->loyaltyTransactions as $txn)
                        <tr>
                            <td class="px-3 py-3 text-slate-500">{{ $txn->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ ucfirst($txn->type) }}</td>
                            <td class="px-3 py-3 text-end {{ $txn->points < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $txn->points }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-3 py-6 text-center text-slate-400">{{ __('No loyalty activity yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>