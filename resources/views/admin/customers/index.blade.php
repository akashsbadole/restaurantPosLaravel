<x-admin-layout :title="__('Customers')">
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="glass-card max-w-3xl p-6">
            <h2 class="font-bold text-black">{{ __('Add a customer') }}</h2>
            <form method="POST" action="{{ route('admin.customers.store') }}" data-ajax class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full glass-input" :value="old('name')" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="phone" :value="__('Phone')" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full glass-input" :value="old('phone')" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full glass-input" :value="old('email')" />
                </div>
                <div>
                    <x-input-label for="address" :value="__('Address')" />
                    <x-text-input id="address" name="address" class="mt-1 block w-full glass-input" :value="old('address')" />
                </div>
                <div class="sm:col-span-2 flex items-end">
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>
        </div>

        <div class="glass-card overflow-x-auto p-6">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <form method="GET" class="flex gap-2">
                    <x-text-input name="q" placeholder="{{ __('Search name or phone') }}" class="glass-input" :value="request('q')" />
                    <x-primary-button>{{ __('Search') }}</x-primary-button>
                </form>
                <div class="flex flex-wrap items-end gap-2">
                    <a href="{{ route('admin.customers.export') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">{{ __('Export CSV') }}</a>
                    <form method="POST" action="{{ route('admin.customers.import') }}" enctype="multipart/form-data" class="flex items-end gap-2">
                        @csrf
                        <input type="file" name="file" accept=".csv,text/csv" required class="glass-input text-xs" />
                        <x-primary-button>{{ __('Import CSV') }}</x-primary-button>
                    </form>
                </div>
            </div>

            <table class="glass-table mt-2 w-full min-w-[640px] text-sm border border-slate-200 rounded-xl">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('Name') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Phone') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Orders') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Points') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('Spent') }}</th>
                        <th class="px-3 py-2 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-700">{{ $customer->name }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $customer->phone }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $customer->orders_count }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $customer->loyalty_points }}</td>
                            <td class="px-3 py-3 text-slate-500">₹{{ number_format($customer->total_spent_paise / 100, 0) }}</td>
                            <td class="px-3 py-3 text-end">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="text-xs font-semibold text-slate-700 hover:underline">{{ __('View') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-6 text-center text-slate-400">{{ __('No customers yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-4">
                {{ $customers->links() }}
            </div>
        </div>
    </div>
</x-admin-layout>