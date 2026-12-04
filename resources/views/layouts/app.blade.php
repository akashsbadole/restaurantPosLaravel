<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-black">
    <div class="flex min-h-screen">
        <div x-data="{ sidebarOpen: false }" class="fixed inset-0 z-40 lg:hidden" :class="sidebarOpen ? '' : 'hidden'">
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
                {{ $slot }}
            </main>
            <footer class="px-4 py-4 text-xs text-slate-500 border-t bg-white sm:px-6 lg:px-8 flex flex-wrap gap-3">
                <a href="{{ route('legal.privacy') }}" class="hover:underline">Privacy</a>
                <a href="{{ route('legal.terms') }}" class="hover:underline">Terms</a>
                <a href="{{ route('legal.cookies') }}" class="hover:underline">Cookies</a>
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-cookie-settings'))" class="hover:underline">Cookie settings</button>
            </footer>
        </div>
    </div>
    @include('components.cookie-banner')
</body>
</html>