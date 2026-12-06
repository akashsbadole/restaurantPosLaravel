<x-admin-layout :title="__('Staff & roles')">
    <div class="space-y-6" x-data="{ submit(e, url) { api.post(url, new FormData(e.target)).then(() => location.reload()).catch(() => {}); } }">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">
                {{ session('error') }}
            </div>
        @endif

        <div class="glass-card max-w-3xl p-6">
            <h2 class="font-bold text-black">{{ __('Add a team member') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Invite by email — new members receive a temporary password.') }}</p>

            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 grid gap-4 sm:grid-cols-[1fr_auto_auto]"
                  @submit.prevent="submit($event, '{{ route('admin.users.store') }}')">
                @csrf
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full glass-input" :value="old('email')" required />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="role" :value="__('Role')" />
                    <select id="role" name="role" class="mt-1 block w-full glass-input border-gray-300" required>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected(old('role') === $roleOption->value)>{{ $roleOption->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                </div>

                <div class="flex items-end">
                    <x-primary-button>{{ __('Add') }}</x-primary-button>
                </div>
            </form>
        </div>

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Team') }}</h2>

            <table class="glass-table mt-4 w-full min-w-[560px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Name') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Email') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Role') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-700">{{ $member->name }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $member->email }}</td>
                            <td class="px-3 py-3">
                                <form method="POST" action="{{ route('admin.users.role', $member->id) }}" class="flex items-center gap-2"
                                      @submit.prevent="submit($event, '{{ route('admin.users.role', $member->id) }}')">
                                    @csrf
                                    @method('PUT')
                                    <select name="role" class="glass-input border-gray-300 text-sm" onchange="this.form.requestSubmit()">
                                        @foreach ($roles as $roleOption)
                                            <option value="{{ $roleOption->value }}" @selected($member->pivot->role === $roleOption->value)>{{ $roleOption->label() }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="px-3 py-3 text-end">
                                @if ($member->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.destroy', $member->id) }}"
                                          @submit.prevent="if (confirm('{{ __('Remove this member?') }}')) submit($event, '{{ route('admin.users.destroy', $member->id) }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Remove') }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">{{ __('You') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('No members yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
