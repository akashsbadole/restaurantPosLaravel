<x-admin-layout :title="__('Reservations')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif

        <div class="glass-card max-w-3xl p-6">
            <h2 class="font-bold text-black">{{ __('New reservation') }}</h2>
            <form method="POST" action="{{ route('admin.reservations.store') }}" data-ajax class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <x-input-label for="customer_name" :value="__('Guest name')" />
                    <x-text-input id="customer_name" name="customer_name" class="mt-1 block w-full glass-input" :value="old('customer_name')" required />
                </div>
                <div>
                    <x-input-label for="phone" :value="__('Phone')" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full glass-input" :value="old('phone')" />
                </div>
                <div>
                    <x-input-label for="reserved_at" :value="__('Date & time')" />
                    <x-text-input id="reserved_at" name="reserved_at" type="datetime-local" class="mt-1 block w-full glass-input" :value="old('reserved_at')" required />
                </div>
                <div>
                    <x-input-label for="party_size" :value="__('Party size')" />
                    <x-text-input id="party_size" name="party_size" type="number" min="1" max="99" class="mt-1 block w-full glass-input" :value="old('party_size', 2)" required />
                </div>
                <div>
                    <x-input-label for="dining_table_id" :value="__('Table (optional)')" />
                    <select id="dining_table_id" name="dining_table_id" class="mt-1 block w-full glass-input border-gray-300">
                        <option value="">{{ __('Any') }}</option>
                        @foreach ($tables as $table)
                            <option value="{{ $table->id }}">{{ $table->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="res_notes" :value="__('Notes')" />
                    <x-text-input id="res_notes" name="notes" class="mt-1 block w-full glass-input" />
                </div>
                <div class="sm:col-span-2"><x-primary-button>{{ __('Save reservation') }}</x-primary-button></div>
            </form>
        </div>

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Upcoming & seated') }}</h2>
            <table class="glass-table mt-4 w-full min-w-[720px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('When') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Guest') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Table') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Party') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($upcoming as $reservation)
                        <tr>
                            <td class="px-3 py-2 text-slate-600">{{ $reservation->reserved_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $reservation->customer_name }} @if($reservation->phone)<span class="text-xs text-slate-400">· {{ $reservation->phone }}</span>@endif</td>
                            <td class="px-3 py-2 text-slate-600">{{ $reservation->diningTable?->name ?? '-' }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $reservation->party_size }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ ucfirst($reservation->status) }}</td>
                            <td class="px-3 py-2">
                                <div class="flex justify-end gap-2">
                                    @if ($reservation->status === 'booked')
                                        <form method="POST" action="{{ route('admin.reservations.seat', $reservation) }}" data-ajax><button class="text-xs font-semibold text-emerald-600 hover:underline">{{ __('Seat') }}</button></form>
                                    @elseif ($reservation->status === 'seated')
                                        <form method="POST" action="{{ route('admin.reservations.complete', $reservation) }}" data-ajax><button class="text-xs font-semibold text-blue-600 hover:underline">{{ __('Complete') }}</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}" data-ajax><button class="text-xs font-semibold text-red-600 hover:underline">{{ __('Cancel') }}</button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">{{ __('No upcoming reservations.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($past->isNotEmpty())
            <div class="glass-card overflow-x-auto p-6">
                <h2 class="font-bold text-black">{{ __('Past') }}</h2>
                <table class="glass-table mt-4 w-full min-w-[560px] text-sm border border-slate-200 rounded-xl">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-start">{{ __('When') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('Guest') }}</th>
                            <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($past as $reservation)
                            <tr>
                                <td class="px-3 py-2 text-slate-600">{{ $reservation->reserved_at?->format('d M Y H:i') }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $reservation->customer_name }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ ucfirst($reservation->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-admin-layout>