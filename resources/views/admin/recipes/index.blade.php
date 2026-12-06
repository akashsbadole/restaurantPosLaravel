<x-admin-layout :title="__('Recipes')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif

        <div class="glass-card max-w-3xl p-6">
            <h2 class="font-bold text-black">{{ __('Map ingredient to menu item') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Stock is deducted from ingredients when orders are placed (enable recipe deduction in Settings).') }}</p>
            <form method="POST" action="{{ route('admin.recipes.store') }}" data-ajax class="mt-4 grid gap-4 sm:grid-cols-3">
                @csrf
                <div>
                    <x-input-label for="menu_item_id" :value="__('Menu item')" />
                    <select id="menu_item_id" name="menu_item_id" class="mt-1 block w-full glass-input border-gray-300" required>
                        <option value="">{{ __('Select') }}</option>
                        @foreach ($menuItems as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="raw_ingredient_id" :value="__('Ingredient')" />
                    <select id="raw_ingredient_id" name="raw_ingredient_id" class="mt-1 block w-full glass-input border-gray-300" required>
                        <option value="">{{ __('Select') }}</option>
                        @foreach ($ingredients as $ingredient)
                            <option value="{{ $ingredient->id }}">{{ $ingredient->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="qty" :value="__('Qty per item')" />
                    <x-text-input id="qty" name="qty" type="number" min="0.001" step="0.001" class="mt-1 block w-full glass-input" required />
                </div>
                <div class="sm:col-span-3"><x-primary-button>{{ __('Save recipe') }}</x-primary-button></div>
            </form>
        </div>

        <div class="glass-card overflow-x-auto p-6">
            <h2 class="font-bold text-black">{{ __('Recipes') }}</h2>
            <table class="glass-table mt-4 w-full min-w-[560px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Menu item') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Ingredient') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Qty') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($menuItems as $item)
                        @forelse ($item->recipeItems as $recipe)
                            <tr>
                                <td class="px-3 py-3 font-medium text-slate-700">{{ $item->name }}</td>
                                <td class="px-3 py-3 text-slate-500">{{ $recipe->rawIngredient?->name }}</td>
                                <td class="px-3 py-3 text-end text-slate-600">{{ $recipe->qty }}</td>
                                <td class="px-3 py-3 text-end">
                                    <form method="POST" action="{{ route('admin.recipes.destroy', $recipe) }}" data-ajax
                                          onsubmit="return confirm('{{ __('Remove this recipe line?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                        @endforelse
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('No recipes yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>