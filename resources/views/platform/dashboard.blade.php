<x-admin-layout :title="__('Platform overview')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 border border-slate-200 rounded-xl">
            @php
                $cards = [
                    ['label' => __('Restaurants'), 'value' => $restaurantCount],
                    ['label' => __('Active + trial subs'), 'value' => $activeSubscriptions],
                    ['label' => __('Paid subs'), 'value' => $paidSubscriptions],
                    ['label' => __('Users'), 'value' => $userCount],
                    ['label' => __('Revenue'), 'value' => number_format($revenuePaise / 100, 0).' INR'],
                    ['label' => __('Failed payments'), 'value' => $failedPayments],
                ];
            @endphp
            @foreach ($cards as $card)
                <div class="glass-card p-5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $card['label'] }}</div>
                    <div class="mt-2 text-2xl font-extrabold text-black">{{ $card['value'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2 border border-slate-200 rounded-xl p-4">
            <div class="glass-card overflow-x-auto p-6">
                <h2 class="font-bold text-black">{{ __('Latest restaurants') }}</h2>
                <table class="glass-table mt-4 w-full text-sm border border-slate-200 rounded-xl">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-start">{{ __('Name') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                            <th class="px-3 py-2 text-end">{{ __('Created') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentRestaurants as $restaurant)
                            <tr>
                                <td class="px-3 py-3 font-medium text-slate-700">{{ $restaurant->name }}</td>
                                <td class="px-3 py-3">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-700' => $restaurant->status === 'active',
                                        'bg-red-100 text-red-700' => $restaurant->status !== 'active',
                                    ])>{{ $restaurant->status }}</span>
                                </td>
                                <td class="px-3 py-3 text-end text-slate-500">{{ $restaurant->created_at->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">{{ __('None yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="glass-card overflow-x-auto p-6">
                <h2 class="font-bold text-black">{{ __('Latest payments') }}</h2>
                <table class="glass-table mt-4 w-full text-sm border border-slate-200 rounded-xl">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-start">{{ __('Restaurant') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('Amount') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentPayments as $payment)
                            <tr>
                                <td class="px-3 py-3 font-medium text-slate-700">{{ $payment->restaurant?->name ?? '—' }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ number_format($payment->amount_paise / 100, 0) }} {{ $payment->currency }}</td>
                                <td class="px-3 py-3">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-700' => $payment->status === 'captured',
                                        'bg-amber-100 text-amber-700' => $payment->status === 'pending',
                                        'bg-red-100 text-red-700' => $payment->status === 'failed',
                                    ])>{{ $payment->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">{{ __('No payments yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
