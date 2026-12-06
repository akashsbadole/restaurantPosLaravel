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
    <div x-data="{ sidebarOpen: false, sidebarExpanded: localStorage.getItem('sidebar_expanded') !== '0' }" class="flex min-h-screen">
        <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 lg:hidden">
            <div class="absolute inset-0 bg-black/30" @click="sidebarOpen = false"></div>
            <aside class="relative h-full w-64 p-4 text-slate-800 bg-white" x-data="{ sidebarExpanded: true }">
                @include('layouts.sidebar')
            </aside>
        </div>

        <aside :class="sidebarExpanded ? 'w-64' : 'w-20'" class="hidden min-h-screen shrink-0 flex-col p-4 text-slate-800 lg:flex transition-all duration-200 border-r border-slate-100 bg-white">
            @include('layouts.sidebar')
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="bg-white border-b border-slate-200 sticky top-0 z-30 flex h-16 items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen" class="p-2 lg:hidden" aria-label="Toggle sidebar">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <button @click="sidebarExpanded = !sidebarExpanded; localStorage.setItem('sidebar_expanded', sidebarExpanded ? '1' : '0')" class="hidden lg:inline-flex p-2 rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-700" :aria-label="sidebarExpanded ? 'Collapse sidebar' : 'Expand sidebar'" :title="sidebarExpanded ? 'Collapse sidebar' : 'Expand sidebar'">
                        <svg x-show="sidebarExpanded" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7M20 19l-7-7 7-7"/></svg>
                        <svg x-show="!sidebarExpanded" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M4 5l7 7-7 7"/></svg>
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
                {{ $header ?? '' }}

                {{ $slot }}
            </main>
            <footer class="mt-auto border-t border-slate-200 bg-white px-4 py-3 text-xs text-slate-500 sm:px-6 lg:px-8 print:hidden">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <a href="{{ route('legal.privacy') }}" class="hover:underline">Privacy</a>
                        <a href="{{ route('legal.terms') }}" class="hover:underline">Terms</a>
                        <a href="{{ route('legal.cookies') }}" class="hover:underline">Cookies</a>
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-cookie-settings'))" class="hover:underline">Cookie settings</button>
                    </div>
                    <a href="https://appixen.com" target="_blank" rel="noopener noreferrer" class="hover:text-slate-700 hover:underline">https://appixen.com</a>
                </div>
            </footer>
        </div>
    </div>
    @include('components.cookie-banner')
</body>
</html>
