<x-admin-layout :title="__('Staff attendance')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif

        <div class="glass-card p-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-bold text-black">{{ __('Daily attendance') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $canManage ? __('Mark attendance for all staff for the selected date.') : __('Mark your attendance for the selected date.') }}</p>
                </div>
                <form method="GET" action="{{ route('admin.staff.attendance') }}" class="flex items-end gap-2">
                    <div>
                        <x-input-label for="date" :value="__('Date')" />
                        <x-text-input id="date" name="date" type="date" class="mt-1 glass-input" :value="$date" />
                    </div>
                    <x-secondary-button type="submit">{{ __('Go') }}</x-secondary-button>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.staff.attendance.store') }}" class="mt-6">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">
                <div class="overflow-x-auto">
                    <table class="glass-table w-full min-w-[760px] text-sm border border-slate-200 rounded-xl">
                        <thead>
                            <tr>
                                <th class="px-3 py-2 text-start">{{ __('Staff') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('Role') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('Clock in') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('Clock out') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($members as $member)
                                @php($row = $attendances->get($member->id))
                                <tr>
                                    <td class="px-3 py-3 font-medium text-slate-700">{{ $member->name }}<div class="text-xs text-slate-400">{{ $member->email }}</div></td>
                                    <td class="px-3 py-3 text-slate-500">{{ $member->pivot->role ?? '' }}</td>
                                    <td class="px-3 py-3">
                                        <select name="attendance[{{ $member->id }}][status]" class="glass-input border-gray-300 text-sm">
                                            @foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'half_day' => 'Half day'] as $value => $label)
                                                <option value="{{ $value }}" @selected(($row->status ?? 'present') === $value)>{{ __($label) }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-3"><input type="time" name="attendance[{{ $member->id }}][clock_in]" value="{{ $row->clock_in ?? '' }}" class="glass-input border-gray-300 text-sm"></td>
                                    <td class="px-3 py-3"><input type="time" name="attendance[{{ $member->id }}][clock_out]" value="{{ $row->clock_out ?? '' }}" class="glass-input border-gray-300 text-sm"></td>
                                    <td class="px-3 py-3"><input type="text" name="attendance[{{ $member->id }}][notes]" value="{{ $row->notes ?? '' }}" maxlength="500" class="glass-input border-gray-300 text-sm w-full" placeholder="{{ __('Optional note') }}"></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">{{ __('No staff members found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    <x-primary-button>{{ __('Save attendance') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
