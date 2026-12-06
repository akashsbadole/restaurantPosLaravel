<x-admin-layout :title="__('Audit logs')">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-black">{{ __('Audit logs') }}</h1>
            <p class="text-sm text-slate-500">{{ __('Track sensitive actions like order cancel/refund/settle and expense entries.') }}</p>
        </div>

        <div class="glass-card overflow-x-auto p-5">
            <table class="glass-table w-full min-w-[900px] text-sm border border-slate-200 rounded-xl">
                <thead><tr><th class="px-3 py-2 text-start">Time</th><th class="px-3 py-2 text-start">User</th><th class="px-3 py-2 text-start">Action</th><th class="px-3 py-2 text-start">Description</th><th class="px-3 py-2 text-start">Details</th></tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-3 py-2 text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-3 py-2 font-medium text-slate-700">{{ $log->action }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $log->description }}</td>
                            <td class="px-3 py-2 text-xs text-slate-500"><pre class="whitespace-pre-wrap">{{ json_encode(['old'=>$log->old_values,'new'=>$log->new_values], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">{{ __('No audit logs yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $logs->links() }}</div>
        </div>
    </div>
</x-admin-layout>
