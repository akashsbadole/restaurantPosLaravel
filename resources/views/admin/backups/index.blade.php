<x-admin-layout :title="__('Database backups')">
    <div class="space-y-6">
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

        <div class="glass-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-black">{{ __('Database backups') }}</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Download a snapshot of your database. Keep copies somewhere safe.') }}</p>
                </div>
                <form method="POST" action="{{ route('admin.backups.create') }}">
                    @csrf
                    <x-primary-button>{{ __('Create backup now') }}</x-primary-button>
                </form>
            </div>

            <table class="glass-table mt-6 w-full text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('File') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Size') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Created') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($backups as $backup)
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-700">{{ $backup['name'] }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ number_format($backup['size'] / 1024, 1) }} KB</td>
                            <td class="px-3 py-3 text-slate-500">{{ $backup['date'] }}</td>
                            <td class="px-3 py-3 text-end">
                                <a href="{{ route('admin.backups.download', $backup['name']) }}" class="text-xs font-semibold text-brand-600 hover:underline">{{ __('Download') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('No backups yet. Create your first one above.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>