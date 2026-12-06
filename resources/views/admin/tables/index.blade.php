<x-admin-layout :title="__('Tables & assignments')">
    <div class="space-y-6" x-data="{ submit(e, url) { api.post(url, new FormData(e.target)).then(() => location.reload()).catch(() => {}); } }">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $errors->first() }}</div>
        @endif

        <div class="glass-card max-w-4xl p-6">
            <h2 class="font-bold text-black">{{ __('Add / assign table') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Create a table and assign a waiter and manager.') }}</p>
            <form method="POST" action="{{ route('admin.tables.store') }}" class="mt-4 grid gap-4 sm:grid-cols-4"
                  @submit.prevent="submit($event, '{{ route('admin.tables.store') }}')">
                @csrf
                <div>
                    <x-input-label for="name" :value="__('Table name/number')" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full glass-input" placeholder="T1" required />
                </div>
                <div>
                    <x-input-label for="waiter_id" :value="__('Waiter')" />
                    <select id="waiter_id" name="waiter_id" class="mt-1 block w-full glass-input border-gray-300">
                        <option value="">{{ __('Unassigned') }}</option>
                        @foreach ($waiters as $waiter)
                            <option value="{{ $waiter->id }}">{{ $waiter->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="manager_id" :value="__('Manager')" />
                    <select id="manager_id" name="manager_id" class="mt-1 block w-full glass-input border-gray-300">
                        <option value="">{{ __('Unassigned') }}</option>
                        @foreach ($managers as $manager)
                            <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end"><x-primary-button>{{ __('Save table') }}</x-primary-button></div>
            </form>
        </div>

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Tables') }}</h2>
            <table class="glass-table mt-4 w-full min-w-[760px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Table') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Waiter') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Manager') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Active') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tables as $table)
                        <tr>
                            <td class="px-3 py-3">
                                <form id="update-table-{{ $table->id }}" method="POST" action="{{ route('admin.tables.update', $table) }}"
                                      @submit.prevent="submit($event, '{{ route('admin.tables.update', $table) }}')">
                                    @csrf
                                    @method('PUT')
                                </form>
                                <input form="update-table-{{ $table->id }}" name="name" value="{{ $table->name }}" class="glass-input border-gray-300 text-sm w-28" required>
                            </td>
                            <td class="px-3 py-3">
                                <select form="update-table-{{ $table->id }}" name="waiter_id" class="glass-input border-gray-300 text-sm">
                                    <option value="">{{ __('Unassigned') }}</option>
                                    @foreach ($waiters as $waiter)
                                        <option value="{{ $waiter->id }}" @selected($table->waiter_id === $waiter->id)>{{ $waiter->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-3">
                                <select form="update-table-{{ $table->id }}" name="manager_id" class="glass-input border-gray-300 text-sm">
                                    <option value="">{{ __('Unassigned') }}</option>
                                    @foreach ($managers as $manager)
                                        <option value="{{ $manager->id }}" @selected($table->manager_id === $manager->id)>{{ $manager->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-3">
                                <label class="inline-flex items-center gap-2 text-sm"><input form="update-table-{{ $table->id }}" type="checkbox" name="is_active" value="1" @checked($table->is_active)> {{ __('Active') }}</label>
                            </td>
                            <td class="px-3 py-3 text-end">
                                <div class="flex gap-2 justify-end">
                                    <button form="update-table-{{ $table->id }}" type="submit" class="text-xs font-semibold text-blue-600 hover:underline">{{ __('Save') }}</button>
                                    <form method="POST" action="{{ route('admin.tables.destroy', $table) }}"
                                          @submit.prevent="if (confirm('{{ __('Remove this table?') }}')) submit($event, '{{ route('admin.tables.destroy', $table) }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">{{ __('No tables yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="mt-3 text-xs text-slate-500">{{ __('Tip: assign waiters (role waiter) and managers (owner/manager role).') }}</p>
        </div>
    </div>
</x-admin-layout>
