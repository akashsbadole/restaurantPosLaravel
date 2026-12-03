<x-admin-layout :title="__('Plans')">
    <div class="grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
        @forelse ($plans as $plan)
            <div class="glass-card p-6">
                <div class="flex items-baseline justify-between gap-2">
                    <h2 class="font-bold text-slate-800">{{ $plan->name }}</h2>
                    <span class="text-xs font-semibold text-slate-400">{{ $plan->code }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ $plan->description }}</p>

                <form method="POST" action="{{ route('platform.plans.update', $plan) }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="name-{{ $plan->id }}" :value="__('Name')" class="text-xs" />
                            <x-text-input id="name-{{ $plan->id }}" name="name" class="mt-1 block w-full glass-input" :value="$plan->name" required />
                        </div>
                        <div>
                            <x-input-label for="price-{{ $plan->id }}" :value="__('Price (paise)')" class="text-xs" />
                            <x-text-input id="price-{{ $plan->id }}" name="price_paise" type="number" class="mt-1 block w-full glass-input" :value="$plan->price_paise" required />
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <x-input-label for="branches-{{ $plan->id }}" :value="__('Branches')" class="text-xs" />
                            <x-text-input id="branches-{{ $plan->id }}" name="limits[branches]" type="number" class="mt-1 block w-full glass-input" :value="$plan->limits['branches'] ?? 1" required />
                            <p class="mt-0.5 text-[10px] text-slate-400">{{ __('-1 = unlimited') }}</p>
                        </div>
                        <div>
                            <x-input-label for="members-{{ $plan->id }}" :value="__('Members')" class="text-xs" />
                            <x-text-input id="members-{{ $plan->id }}" name="limits[members]" type="number" class="mt-1 block w-full glass-input" :value="$plan->limits['members'] ?? 3" required />
                        </div>
                        <div>
                            <x-input-label for="menu-{{ $plan->id }}" :value="__('Menu items')" class="text-xs" />
                            <x-text-input id="menu-{{ $plan->id }}" name="limits[menu_items]" type="number" class="mt-1 block w-full glass-input" :value="$plan->limits['menu_items'] ?? 50" required />
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="hidden" name="interval" value="{{ $plan->interval }}">
                            <input type="checkbox" name="is_active" value="1" @checked($plan->is_active) class="rounded border-gray-300 text-brand-600">
                            {{ __('Active') }}
                        </label>
                        <span class="text-xs text-slate-400">{{ $plan->subscriptions_count }} {{ __('subs') }}</span>
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button class="text-sm">{{ __('Save') }}</x-primary-button>
                    </div>
                </form>
            </div>
        @empty
            <div class="glass-card p-8 text-center text-slate-400">{{ __('No plans seeded yet. Run php artisan db:seed.') }}</div>
        @endforelse
    </div>
</x-admin-layout>
