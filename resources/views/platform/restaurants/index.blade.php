<x-admin-layout :title="__('Restaurants')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif

        <div class="glass-card overflow-x-auto p-6">
            <form method="GET" action="{{ route('platform.restaurants.index') }}" class="flex gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="{{ __('Search name or slug…') }}"
                       class="glass-input flex-1 border-gray-300 text-sm">
                <button type="submit" class="glass-btn glass-btn-blue">{{ __('Search') }}</button>
            </form>

            <table class="glass-table mt-4 w-full min-w-[720px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Restaurant') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Members') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($restaurants as $restaurant)
                        <tr>
                            <td class="px-3 py-3">
                                <div class="font-medium text-slate-700">{{ $restaurant->name }}</div>
                                <div class="text-xs text-slate-400">{{ $restaurant->slug }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-700' => $restaurant->status === 'active',
                                    'bg-red-100 text-red-700' => $restaurant->status !== 'active',
                                ])>{{ $restaurant->status }}</span>
                            </td>
                            <td class="px-3 py-3 text-slate-600">{{ $restaurant->members_count }}</td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <form method="POST" action="{{ route('platform.restaurants.toggle', $restaurant) }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold {{ $restaurant->status === 'active' ? 'text-red-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $restaurant->status === 'active' ? __('Suspend') : __('Activate') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('platform.restaurants.extend-trial', $restaurant) }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-amber-600 hover:underline">{{ __('Extend trial') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('platform.restaurants.impersonate', $restaurant) }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-brand-600 hover:underline">{{ __('Impersonate') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('No restaurants found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-4">{{ $restaurants->links() }}</div>
        </div>
    </div>
</x-admin-layout>
