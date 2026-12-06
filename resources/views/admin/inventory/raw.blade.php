<x-admin-layout :title="__('Raw ingredients')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif>

        <div class="glass-card max-w-3xl p-6">
            <h2 class="font-bold text-black">{{ __('Add ingredient') }}</h2>
            <form method="POST" action="{{ route('admin.raw.store') }}" data-ajax class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full glass-input" :value="old('name')" required />
                </div>
                <div>
                    <x-input-label for="unit" :value="__('Unit (kg, L, pcs)')" />
                    <x-text-input id="unit" name="unit" class="mt-1 block w-full glass-input" :value="old('unit')" />
                </div>
                <div>
                    <x-input-label for="quantity" :value="__('Quantity in stock')" />
                    <x-text-input id="quantity" name="quantity" type="number" min="0" step="0.001" class="mt-1 block w-full glass-input" :value="old('quantity', 0)" required />
                </div>
                <div>
                    <x-input-label for="reorder_point" :value="__('Reorder point')" />
                    <x-text-input id="reorder_point" name="reorder_point" type="number" min="0" step="0.001" class="mt-1 block w-full glass-input" :value="old('reorder_point', 0)" required />
                </div>
                <div>
                    <x-input-label for="cost" :value="__('Unit cost (optional)')" />
                    <x-text-input id="cost" name="cost" type="number" min="0" step="0.01" class="mt-1 block w-full glass-input" :value="old('cost')" />
                </div>
                <div class="sm:col-span-2"><x-primary-button>{{ __('Save ingredient') }}</x-primary-button></div>
            </form>
        </div>

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Ingredients') }}</h2>
            <table class="glass-table mt-4 w-full min-w-[640px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Name') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Unit') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('In stock') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Reorder') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Status') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ingredients as $ingredient)
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-700">{{ $ingredient->name }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $ingredient->unit }}</td>
                            <td class="px-3 py-3 text-end text-slate-600">{{ $ingredient->quantity }}</td>
                            <td class="px-3 py-3 text-end text-slate-600">{{ $ingredient->reorder_point }}</td>
                            <td class="px-3 py-3">
                                @if ($ingredient->isLowStock())
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">{{ __('Low stock') }}</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">{{ __('OK') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-end">
                                <form method="POST" action="{{ route('admin.raw.destroy', $ingredient) }}" data-ajax
                                      onsubmit="return confirm('{{ __('Remove this ingredient?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">{{ __('No ingredients yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>