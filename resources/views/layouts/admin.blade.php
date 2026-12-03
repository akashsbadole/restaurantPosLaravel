<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0b1220">

        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-800">
        <div class="flex min-h-screen">
            <div x-data="{ sidebarOpen: false }" class="fixed inset-0 z-40 lg:hidden" :class="sidebarOpen ? '' : 'hidden'">
                <div class="absolute inset-0 bg-slate-950/50" @click="sidebarOpen = false"></div>
                <aside class="glass-sidebar relative h-full w-64 p-4 text-slate-100">
                    @include('layouts.sidebar')
                </aside>
            </div>

            <aside class="glass-sidebar hidden w-64 shrink-0 flex-col p-4 text-slate-100 lg:flex">
                @include('layouts.sidebar')
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="glass-nav sticky top-0 z-30 flex h-16 items-center justify-between px-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button @click="$data.sidebarOpen = ! $data.sidebarOpen" class="glass-btn glass-btn-ghost !p-2 lg:hidden">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <div class="text-sm font-semibold text-slate-600">
                            {{ request()->routeIs('platform.*') ? __('Platform Console') : __('Restaurant Admin') }}
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('dashboard') }}" class="glass-btn glass-btn-ghost text-sm">{{ __('Back to app') }}</a>
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="glass-btn glass-btn-ghost text-sm">
                                    <span>{{ Auth::user()->name }}</span>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')"
                                            onclick="event.preventDefault(); this.closest('form').submit();">
                                        {{ __('Log Out') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
