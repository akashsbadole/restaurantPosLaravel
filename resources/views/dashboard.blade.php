<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($restaurant === null)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-semibold">{{ __('Welcome to Appixen POS') }}</h3>
                        <p class="mt-2 text-sm text-gray-600">{{ __('You are not part of a restaurant yet. Create one or ask an owner to invite you to see your dashboard.') }}</p>
                        <a href="{{ route('profile.edit') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-black uppercase tracking-widest hover:bg-gray-700">
                            {{ __('Go to profile') }}
                        </a>
                    </div>
                </div>
            @else
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ $restaurant->name }}</h3>
                        <p class="text-sm text-gray-500">{{ __('Plan') }}: {{ $plan->name }}</p>
                    </div>
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        {{ __('Open admin panel') }}
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($widgets as $widget)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                            <div class="flex items-center justify-between">
                                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $widget['label'] }}</div>
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-{{ $widget['color'] }}-100 text-{{ $widget['color'] }}-600">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $widget['icon'] }}" />
                                    </svg>
                                </span>
                            </div>
                            <div class="mt-2 text-2xl font-extrabold text-gray-900">{{ $widget['value'] }}</div>
                            <div class="mt-1 text-xs text-gray-500">{{ $widget['sub'] }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h4 class="text-base font-semibold text-gray-900">{{ __('Recent orders') }}</h4>
                        @if ($recentOrders->isEmpty())
                            <p class="mt-4 text-sm text-gray-500">{{ __('No orders yet. Start selling to see them here.') }}</p>
                        @else
                            <div class="mt-4 divide-y divide-gray-100">
                                @foreach ($recentOrders as $order)
                                    <div class="flex items-center justify-between py-2">
                                        <div>
                                            <span class="font-medium text-gray-900">{{ $order->code }}</span>
                                            <span class="ml-2 text-xs text-gray-500">{{ $order->type->label() }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-sm font-semibold text-gray-900">₹{{ number_format($order->total_paise / 100, 0) }}</span>
                                            <span class="ml-2 text-xs text-gray-500">{{ $order->status->label() }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <a href="{{ route('admin.orders.index') }}" class="mt-4 inline-block text-sm font-semibold text-indigo-600 hover:underline">{{ __('View all orders') }} &rarr;</a>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h4 class="text-base font-semibold text-gray-900">{{ __('Quick actions') }}</h4>
                        <!-- quick actions table has blue border via inline classes on the links -->
                            @foreach ($quickActions as $action)
                                <a href="{{ $action['url'] }}" class="inline-flex items-center justify-center rounded-md border border-blue-300 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">
                                    {{ $action['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h4 class="text-base font-semibold text-gray-900">{{ __('Reports & insights') }}</h4>
                    <p class="mt-2 text-sm text-gray-600">{{ __('Track sales, top menu items and revenue by category.') }}</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">{{ __('View reports') }}</a>
                        <a href="{{ route('admin.kitchen.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 hover:bg-gray-50">{{ __('Kitchen display') }}</a>
                        <a href="{{ route('admin.inventory.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 hover:bg-gray-50">{{ __('Inventory') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
