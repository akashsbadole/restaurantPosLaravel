<x-admin-layout :title="__('Menu')">
    <div class="space-y-6" x-data="{ submit(e, url) { api.post(url, new FormData(e.target)).then(() => location.reload()).catch(() => {}); } }">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($menuLimit !== null && $menuCount >= $menuLimit)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                <span>{{ __('You have used :used of :limit menu items on your plan.', ['used' => $menuCount, 'limit' => $menuLimit]) }}</span>
                <a href="{{ route('billing.plans') }}" class="glass-btn glass-btn-primary !py-1.5 text-xs">{{ __('Upgrade') }}</a>
            </div>
        @endif

        @if ($canManage)
            <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
                <div class="space-y-6">
                    <div class="glass-card p-5" x-data="{ open: false }">
                        <button type="button" @click="open = ! open" class="flex w-full items-center justify-between font-bold text-black">
                            {{ __('Add category') }}
                            <span class="text-brand-600" x-text="open ? '-' : '+'"></span>
                        </button>
                        <form x-show="open" x-cloak method="POST" action="{{ route('admin.menu.categories.store') }}" class="mt-4 space-y-3"
                              @submit.prevent="submit($event, '{{ route('admin.menu.categories.store') }}')">
                            @csrf
                            <x-text-input name="name" class="block w-full" placeholder="{{ __('e.g. Starters') }}" :value="old('name')" required />
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                            <x-primary-button class="w-full justify-center">{{ __('Add category') }}</x-primary-button>
                        </form>
                    </div>

                    <div class="glass-card p-5" x-data="{ open: false }">
                        <button type="button" @click="open = ! open" class="flex w-full items-center justify-between font-bold text-black">
                            {{ __('Add menu item') }}
                            <span class="text-brand-600" x-text="open ? '-' : '+'"></span>
                        </button>
                        <form x-show="open" x-cloak method="POST" action="{{ route('admin.menu.items.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3"
                              @submit.prevent="submit($event, '{{ route('admin.menu.items.store') }}')">
                            @csrf
                            <div>
                                <x-input-label for="item-name" :value="__('Name')" />
                                <x-text-input id="item-name" name="name" class="mt-1 block w-full" :value="old('name')" required />
                                <x-input-error :messages="$errors->get('name')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="item-description" :value="__('Description')" />
                                <x-text-input id="item-description" name="description" class="mt-1 block w-full" :value="old('description')" />
                            </div>
                            <div>
                                <x-input-label for="item-image" :value="__('Image (optional)')" />
                                <input id="item-image" name="image" type="file" accept="image/*" class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700" />
                                <p class="mt-0.5 text-[10px] text-slate-400">{{ __('JPG/PNG/WebP, max 2MB') }}</p>
                                <x-input-error :messages="$errors->get('image')" class="mt-1" />
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <x-input-label for="item-price" :value="__('Price')" />
                                    <x-text-input id="item-price" name="price" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="old('price')" required placeholder="e.g. 125.50" />
                                    <p class="mt-0.5 text-[10px] text-slate-400">{{ __('in your currency (e.g. 125.50)') }}</p>
                                    <x-input-error :messages="$errors->get('price_paise')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="item-category" :value="__('Category')" />
                                    <select id="item-category" name="category_id" class="mt-1 block w-full glass-input border-gray-300">
                                        <option value="">{{ __('Uncategorized') }}</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
                                </div>
                            </div>
                            <x-primary-button class="w-full justify-center">{{ __('Add item') }}</x-primary-button>
                        </form>
                    </div>

                    <div class="glass-card p-5" x-data="{ open: false }">
                        <button type="button" @click="open = ! open" class="flex w-full items-center justify-between font-bold text-black">
                            {{ __('Import / export items') }}
                            <span class="text-brand-600" x-text="open ? '-' : '+'"></span>
                        </button>
                        <div x-show="open" x-cloak class="mt-4 space-y-3">
                            <a href="{{ route('admin.menu.items.export') }}" class="glass-btn glass-btn-blue w-full justify-center !py-1.5 text-xs">{{ __('Export items CSV') }}</a>
                            <form method="POST" action="{{ route('admin.menu.items.import') }}" enctype="multipart/form-data" class="space-y-2"
                                  @submit.prevent="submit($event, '{{ route('admin.menu.items.import') }}')">
                                @csrf
                                <input type="file" name="file" accept=".csv,text/csv" required class="block w-full text-xs text-slate-600 file:mr-2 file:rounded file:border-0 file:bg-brand-50 file:px-2 file:py-1 file:text-xs file:font-semibold file:text-brand-700" />
                                <p class="text-[10px] text-slate-400">{{ __('Columns: Name, Description, Price, Category, Available, Sold Out') }}</p>
                                <x-primary-button class="w-full justify-center !py-1.5 text-xs">{{ __('Import items CSV') }}</x-primary-button>
                            </form>
                        </div>
                    </div>

                    <div class="glass-card p-5" x-data="{ open: false }">
                        <button type="button" @click="open = ! open" class="flex w-full items-center justify-between font-bold text-black">
                            {{ __('Modifier groups') }}
                            <span class="text-brand-600" x-text="open ? '-' : '+'"></span>
                        </button>
                        <div x-show="open" x-cloak class="mt-4 space-y-3">
                            <form method="POST" action="{{ route('admin.menu.groups.store') }}" class="space-y-2"
                                  @submit.prevent="submit($event, '{{ route('admin.menu.groups.store') }}')">
                                @csrf
                                <x-text-input name="name" class="block w-full" placeholder="{{ __('e.g. Size') }}" :value="old('name')" required />
                                <div class="flex gap-2">
                                    <x-text-input name="min_select" type="number" min="0" max="20" class="block w-20" placeholder="Min" :value="old('min_select', 0)" />
                                    <x-text-input name="max_select" type="number" min="1" max="20" class="block w-20" placeholder="Max" :value="old('max_select', 1)" />
                                    <x-primary-button class="!py-1.5 text-xs">{{ __('Add') }}</x-primary-button>
                                </div>
                            </form>

                            <div class="space-y-3">
                                @forelse ($modifierGroups as $group)
                                    <div class="rounded-lg border border-slate-200 p-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-semibold text-slate-700">{{ $group->name }} <span class="text-xs font-normal text-slate-400">({{ $group->min_select }}-{{ $group->max_select }})</span></span>
                                            <form method="POST" action="{{ route('admin.menu.groups.destroy', $group) }}"
                                                  @submit.prevent="if (confirm('{{ __('Delete this group?') }}')) submit($event, '{{ route('admin.menu.groups.destroy', $group) }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Delete') }}</button>
                                            </form>
                                        </div>
                                        <ul class="mt-2 space-y-1">
                                            @forelse ($group->options as $option)
                                                <li class="flex items-center justify-between text-xs text-slate-500">
                                                    <span>{{ $option->name }}</span>
                                                    <span>+{{ number_format($option->price_paise / 100, 2) }}</span>
                                                </li>
                                            @empty
                                                <li class="text-xs text-slate-400">{{ __('No options yet.') }}</li>
                                            @endforelse
                                        </ul>
                                        <form method="POST" action="{{ route('admin.menu.options.store', $group) }}" class="mt-2 flex gap-2"
                                              @submit.prevent="submit($event, '{{ route('admin.menu.options.store', $group) }}')">
                                            @csrf
                                            <x-text-input name="name" class="block flex-1 text-xs" placeholder="{{ __('Option name') }}" required />
                                            <x-text-input name="price" type="number" min="0" step="0.01" class="block w-24 text-xs" placeholder="Price" />
                                            <button type="submit" class="glass-btn glass-btn-blue !py-1 text-xs">{{ __('Add') }}</button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">{{ __('No modifier groups yet.') }}</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    @forelse ($categories as $category)
                        <div class="glass-card p-5" x-data="{ editing: false }">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                @if ($canManage)
                                    <form x-show="editing" x-cloak method="POST" action="{{ route('admin.menu.categories.update', $category) }}" class="flex flex-1 items-center gap-2"
                                          @submit.prevent="submit($event, '{{ route('admin.menu.categories.update', $category) }}')">
                                        @csrf
                                        @method('PUT')
                                        <x-text-input name="name" class="block flex-1" :value="$category->name" required />
                                        <x-primary-button class="!py-1.5 text-xs">{{ __('Save') }}</x-primary-button>
                                        <button type="button" @click="editing = false" class="glass-btn glass-btn-ghost !py-1.5 text-xs">{{ __('Cancel') }}</button>
                                    </form>
                                @endif
                                <h2 @if($canManage) x-show="! editing" @endif class="font-bold text-black">
                                    {{ $category->name }}
                                    <span class="ml-1 text-xs font-normal text-slate-400">{{ $category->items->count() }} {{ __('items') }}</span>
                                </h2>
                                @if ($canManage)
                                    <div x-show="! editing" class="flex items-center gap-2">
                                        <button type="button" @click="editing = true" class="text-xs font-semibold text-brand-600 hover:underline">{{ __('Rename') }}</button>
                                        <form method="POST" action="{{ route('admin.menu.categories.destroy', $category) }}"
                                              @submit.prevent="if (confirm('{{ __('Delete category? Its items become uncategorized.') }}')) submit($event, '{{ route('admin.menu.categories.destroy', $category) }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            <table class="glass-table mt-4 w-full text-sm border border-slate-200 rounded-xl">
                                <thead>
                                    <tr>
                                        <th class="px-3 py-2 text-start">{{ __('Item') }}</th>
                                        <th class="px-3 py-2 text-end">{{ __('Price') }}</th>
                                        <th class="px-3 py-2 text-center">{{ __('Status') }}</th>
                                        @if ($canManage)
                                            <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($category->items as $item)
                                        <tr x-data="{ editing: false }">
                                            <td class="px-3 py-3">
                                                <div x-show="! editing" class="flex items-start gap-3">
                                                    @if($item->image_path)
                                                        <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->name }}" class="h-10 w-10 rounded-lg object-cover ring-1 ring-slate-200">
                                                    @else
                                                        <div class="h-10 w-10 shrink-0 rounded-lg bg-slate-100 ring-1 ring-slate-200 flex items-center justify-center text-[10px] text-slate-400">IMG</div>
                                                    @endif
                                                    <div>
                                                        <div class="font-medium text-slate-700">{{ $item->name }}</div>
                                                        @if ($item->description)
                                                            <div class="text-xs text-slate-400">{{ $item->description }}</div>
                                                        @endif
                                                    </div>
                                                </div>
                                                @if ($canManage)
                                                                                                        <form x-show="editing" x-cloak method="POST" action="{{ route('admin.menu.items.update', $item) }}" enctype="multipart/form-data" class="space-y-2"
                                                                      @submit.prevent="submit($event, '{{ route('admin.menu.items.update', $item) }}')">
                                                        @csrf
                                                        @method('PUT')
                                                        <x-text-input name="name" class="block w-full" :value="$item->name" required />
                                                        <x-text-input name="description" class="block w-full" :value="$item->description" placeholder="{{ __('Description') }}" />
                                                        <div class="flex gap-2">
                                                            <x-text-input name="price" type="number" min="0" step="0.01" class="block w-32" :value="number_format($item->price_paise / 100, 2, '.', '')" required />
                                                            <select name="category_id" class="glass-input border-gray-300 text-sm">
                                                                <option value="">{{ __('Uncategorized') }}</option>
                                                                @foreach ($categories as $cat)
                                                                    <option value="{{ $cat->id }}" @selected($item->category_id === $cat->id)>{{ $cat->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="flex items-center gap-3">
                                                            @if($item->image_path)
                                                                <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->name }}" class="h-10 w-10 rounded-lg object-cover ring-1 ring-slate-200">
                                                            @endif
                                                            <input name="image" type="file" accept="image/*" class="block w-full text-xs text-slate-600 file:mr-2 file:rounded file:border-0 file:bg-brand-50 file:px-2 file:py-1 file:text-xs file:font-semibold file:text-brand-700" />
                                                        </div>
                                                        @if($item->image_path)
                                                            <label class="inline-flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300"> {{ __('Remove image') }}</label>
                                                        @endif
                                                        @if ($modifierGroups->isNotEmpty())
                                                            <div class="text-xs text-slate-500">
                                                                <span class="font-medium">{{ __('Modifier groups:') }}</span>
                                                                @foreach ($modifierGroups as $group)
                                                                    <label class="mr-3 inline-flex items-center gap-1">
                                                                        <input type="checkbox" name="modifier_groups[]" value="{{ $group->id }}" class="rounded border-slate-300"
                                                                            @checked($item->modifierGroups->contains($group->id))>
                                                                        {{ $group->name }}
                                                                    </label>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                        <div class="flex gap-2">
                                                            <x-primary-button class="!py-1.5 text-xs">{{ __('Save') }}</x-primary-button>
                                                            <button type="button" @click="editing = false" class="glass-btn glass-btn-blue !py-1.5 text-xs">{{ __('Cancel') }}</button>
                                                        </div>
                                                    </form>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3 text-end font-semibold text-slate-700">
                                                {{ number_format($item->price_paise / 100, 0) }}
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                @if ($item->is_sold_out)
                                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">{{ __('Sold out') }}</span>
                                                @elseif (! $item->is_available)
                                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ __('Hidden') }}</span>
                                                @else
                                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">{{ __('Available') }}</span>
                                                @endif
                                            </td>
                                            @if ($canManage)
                                                <td class="px-3 py-3">
                                                    <div class="flex flex-wrap justify-end gap-2">
                                                        <button type="button" @click="editing = ! editing" class="text-xs font-semibold text-brand-600 hover:underline">
                                                            <span x-show="editing">{{ __('Close') }}</span>
                                                            <span x-show="! editing">{{ __('Edit') }}</span>
                                                        </button>
                                                        <form method="POST" action="{{ route('admin.menu.items.toggle', [$item, 'is_sold_out']) }}"
                                                              @submit.prevent="submit($event, '{{ route('admin.menu.items.toggle', [$item, 'is_sold_out']) }}')">
                                                            @csrf
                                                            <button type="submit" class="text-xs font-semibold {{ $item->is_sold_out ? 'text-emerald-600' : 'text-red-600' }} hover:underline">
                                                                {{ $item->is_sold_out ? __('Mark available') : __('Mark sold out') }}
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.menu.items.toggle', [$item, 'is_available']) }}"
                                                              @submit.prevent="submit($event, '{{ route('admin.menu.items.toggle', [$item, 'is_available']) }}')">
                                                            @csrf
                                                            <button type="submit" class="text-xs font-semibold text-slate-500 hover:underline">
                                                                {{ $item->is_available ? __('Hide') : __('Show') }}
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.menu.items.destroy', $item) }}"
                                                              @submit.prevent="if (confirm('{{ __('Delete this item?') }}')) submit($event, '{{ route('admin.menu.items.destroy', $item) }}')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">{{ __('Delete') }}</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-3 py-4 text-center text-slate-400">{{ __('No items yet.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @empty
                        <div class="glass-card p-8 text-center text-slate-400">
                            {{ __('No categories yet. Add your first category to start building the menu.') }}
                        </div>
                    @endforelse

                    @if ($uncategorized->isNotEmpty())
                        <div class="glass-card p-5">
                            <h2 class="font-bold text-black">{{ __('Uncategorized') }}</h2>
                            <ul class="mt-3 space-y-2">
                                @foreach ($uncategorized as $item)
                                    <li class="flex items-center justify-between text-sm">
                                        <span class="text-slate-600">{{ $item->name }}</span>
                                        <span class="font-semibold text-slate-700">{{ number_format($item->price_paise / 100, 0) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="glass-card p-5">
                <p class="text-sm text-slate-500">{{ __('Only owners and managers can edit the menu. What you see below is the live menu.') }}</p>
            </div>
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($categories as $category)
                    <div class="glass-card p-5">
                        <h2 class="font-bold text-black">{{ $category->name }}</h2>
                        <ul class="mt-3 divide-y divide-white/40">
                            @foreach ($category->items as $item)
                                <li class="flex items-center justify-between gap-3 py-2 text-sm">
                                    <span class="text-slate-600">{{ $item->name }}</span>
                                    <span class="font-semibold text-slate-700">{{ number_format($item->price_paise / 100, 0) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <div class="glass-card p-8 text-center text-slate-400">{{ __('Menu is empty.') }}</div>
                @endforelse
            </div>
        @endif
    </div>
</x-admin-layout>


