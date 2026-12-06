<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Table QR codes') }} — {{ config('app.name', 'Appixen POS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="text-slate-900 antialiased" style="background: #ffffff;">
    <div class="flex min-h-screen">
        <div x-data="{ sidebarOpen: false, sidebarExpanded: true }" class="fixed inset-0 z-40 lg:hidden" :class="sidebarOpen ? '' : 'hidden'">
            <div class="absolute inset-0" @click="sidebarOpen = false"></div>
            <aside class="relative h-full w-64 p-4 text-slate-800">
                @include('layouts.sidebar')
            </aside>
        </div>

        <aside class="hidden w-64 shrink-0 flex-col p-4 text-slate-800 lg:flex">
            @include('layouts.sidebar')
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="bg-white border-b border-slate-200 sticky top-0 z-30 flex h-16 items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button @click="$data.sidebarOpen = ! $data.sidebarOpen" class="p-2 lg:hidden" aria-label="Toggle sidebar">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="text-sm font-semibold">
                        {{ request()->routeIs('platform.*') ? __('Platform Console') : __('Restaurant Admin') }}
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="text-sm text-slate-500 hover:text-slate-700">{{ __('Back to app') }}</a>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">

                @if (session('status'))
                    <div class="mt-4 rounded border border-emerald-300 p-3 text-sm text-emerald-700" style="background: #f0fdf4;">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="mt-4 rounded border border-red-300 p-3 text-sm text-red-700" style="background: #fef2f2;">{{ session('error') }}</div>
                @endif

                <section class="mt-6 rounded border border-slate-200 p-4">
                    <h2 class="text-base font-semibold">{{ __('Customize tables') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('One table number per line. Customers scan the code and order from that table.') }}</p>
                    <form method="POST" action="{{ route('admin.qr-menu.tables') }}" class="mt-3">
                        @csrf
                        <textarea name="tables" rows="5" maxlength="2000"
                              class="w-full rounded border border-slate-300 px-3 py-2 text-sm outline-none focus:border-slate-500"
                              placeholder="1&#10;2&#10;3">{{ implode("\n", $tables) }}</textarea>
                        <button type="submit" class="mt-3 rounded border border-slate-900 px-4 py-2 text-sm font-medium hover:bg-slate-100">
                            {{ __('Save tables') }}
                        </button>
                    </form>
                </section>

                <section class="mt-8">
                    <h2 class="text-base font-semibold">{{ __('Your codes') }}</h2>
                    <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($tables as $table)
                            <div class="rounded border border-slate-200 p-4 text-center">
                                <p class="text-sm font-medium">{{ __('Table') }} {{ $table }}</p>
                                <img src="{{ route('admin.qr-menu.qr', $table) }}"
                                     alt="{{ __('QR code for table') }} {{ $table }}"
                                     class="mx-auto mt-3 h-36 w-36">
                                <a href="{{ route('guest.order', ['restaurant' => $restaurant, 'table' => $table]) }}"
                                   target="_blank"
                                   class="mt-3 inline-block text-xs text-slate-600 underline">
                                    {{ __('Preview menu') }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                </section>

                <p class="mt-10 text-center text-xs text-slate-400">{{ __('Print the PDF and place the codes on your tables.') }}</p>
            </main>
        </div>
    </div>
</body>
</html>