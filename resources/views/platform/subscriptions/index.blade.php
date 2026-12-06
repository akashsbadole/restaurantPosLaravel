<x-admin-layout :title="__('Subscriptions')">
    <div class="glass-card overflow-x-auto p-6">
        <h2 class="font-bold text-black">{{ __('All subscriptions') }}</h2>

        <table class="glass-table mt-4 w-full min-w-[760px] text-sm border border-slate-200 rounded-xl">
            <thead>
                <tr>
                    <th class="px-3 py-2 text-start">{{ __('Restaurant') }}</th>
                    <th class="px-3 py-2 text-start">{{ __('Plan') }}</th>
                    <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                    <th class="px-3 py-2 text-start">{{ __('Renews / ends') }}</th>
                    <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscriptions as $subscription)
                    <tr>
                        <td class="px-3 py-3 font-medium text-slate-700">{{ $subscription->restaurant->name }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $subscription->plan->name }}</td>
                        <td class="px-3 py-3">
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-emerald-100 text-emerald-700' => $subscription->status === 'active',
                                'bg-amber-100 text-amber-700' => $subscription->status === 'trialing',
                                'bg-slate-200 text-slate-600' => in_array($subscription->status, ['expired', 'canceled'], true),
                                'bg-red-100 text-red-700' => $subscription->status === 'past_due',
                            ])>{{ $subscription->status }}</span>
                        </td>
                        <td class="px-3 py-3 text-slate-500">
                            {{ $subscription->current_period_ends_at?->format('d M Y') ?? $subscription->trial_ends_at?->format('d M Y') ?? __('—') }}
                        </td>
                        <td class="px-3 py-3 text-end">
                            @unless ($subscription->status === 'active' && $subscription->current_period_ends_at?->isFuture())
                                <form method="POST" action="{{ route('platform.subscriptions.extend', $subscription) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-amber-600 hover:underline">{{ __('+14 days') }}</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">{{ __('No subscriptions yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">{{ $subscriptions->links() }}</div>
    </div>
</x-admin-layout>
