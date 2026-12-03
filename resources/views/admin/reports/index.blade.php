<x-admin-layout :title="__('Reports')">
    <div class="glass-card p-8 text-center">
        <h2 class="text-xl font-bold text-slate-800">{{ __('Reports are coming next') }}</h2>
        <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
            {{ __('Sales, food-cost and staff reports with CSV export arrive with the inventory & reports build.') }}
        </p>
        <a href="{{ route('admin.dashboard') }}" class="glass-btn glass-btn-ghost mt-6">{{ __('Back to dashboard') }}</a>
    </div>
</x-admin-layout>
