<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-white">

    <div x-data="{ sidebarOpen: false, sidebarExpanded: localStorage.getItem('sidebar_expanded') !== '0' }" class="flex min-h-screen">

        <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 lg:hidden">
            <div class="absolute inset-0 bg-black/30" @click="sidebarOpen = false"></div>
            <aside class="relative h-full w-64 p-4 text-slate-800 bg-white" x-data="{ sidebarExpanded: true }">
                @include('layouts.sidebar')
            </aside>
        </div>

        <aside :class="sidebarExpanded ? 'w-64' : 'w-20'" class="hidden min-h-screen shrink-0 flex-col p-4 text-slate-800 lg:flex transition-all duration-200 border-r border-slate-100 bg-white print:hidden">
            @include('layouts.sidebar')
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="bg-white border-b border-slate-200 sticky top-0 z-30 flex h-16 items-center justify-between px-4 sm:px-6 print:hidden">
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
                    @php $locs = ['en'=>'English','mr'=>'मराठी','hi'=>'हिंदी']; $cur = app()->getLocale(); $next = array_values(array_keys($locs))[(array_search($cur,array_keys($locs))+1)%3]; @endphp
                    <a href="{{ route('locale.switch', ['locale' => $next]) }}" class="text-sm text-blue-500 hover:text-blue-600 p-2 border border-slate-200 rounded-xl" title="{{ __('Language') }}">{{ $locs[$cur] }}</a>
                    <a href="{{ route('dashboard') }}" class="text-sm text-blue-500 hover:text-blue-600 p-2 border border-slate-200 rounded-xl">{{ __('Back to app') }}</a>

                    @php($unreadNotifications = Auth::user()->unreadNotifications()->latest()->limit(8)->get())
                    <x-dropdown align="right" width="w-80">
                        <x-slot name="trigger">
                            <button class="relative p-2" aria-label="{{ __('Notifications') }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="flex items-center justify-between px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <span>{{ __('Notifications') }}</span>
                                @if ($unreadNotifications->isNotEmpty())
                                    <form method="POST" action="{{ route('admin.notifications.readAll') }}">
                                        @csrf
                                        <button type="submit" class="text-slate-600 hover:underline normal-case">{{ __('Mark all read') }}</button>
                                    </form>
                                @endif
                            </div>
                            @forelse ($unreadNotifications as $notification)
                                <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                    @csrf
                                    <input type="hidden" name="redirect" value="{{ $notification->data['url'] ?? '/admin' }}">
                                    <button type="submit" class="w-full px-4 py-2.5 text-start">
                                        <div class="text-sm font-medium">{{ $notification->data['title'] ?? __('Notification') }}</div>
                                        @if (! empty($notification->data['body']))
                                            <div class="mt-0.5 text-xs text-slate-400">{{ $notification->data['body'] }}</div>
                                        @endif
                                        <div class="mt-0.5 text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</div>
                                    </button>
                                </form>
                            @empty
                                <div class="px-4 py-3 text-sm text-slate-500">{{ __('No unread notifications.') }}</div>
                            @endforelse
                        </x-slot>
                    </x-dropdown>

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="text-sm underline text-blue-500 hover:text-blue-600" aria-label="{{ __('Account menu') }}">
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

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 print:p-0">
                @if (($trialBanner ?? null) !== null)
                    @if ($trialBanner['state'] === 'active')
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200 print:hidden">
                            <span>{{ __('Your :days-day trial ends soon. Choose a plan to keep premium features.', ['days' => $trialBanner['daysLeft']]) }}</span>
                            <a href="{{ route('billing.plans') }}" class="glass-btn glass-btn-primary !py-1.5 text-xs">{{ __('Choose a plan') }}</a>
                        </div>
                    @else
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200 print:hidden">
                            <span>{{ __('Your 14-day trial has expired. Subscribe to keep premium features.') }}</span>
                            <a href="{{ route('billing.plans') }}" class="glass-btn glass-btn-primary !py-1.5 text-xs">{{ __('Subscribe now') }}</a>
                        </div>
                    @endif
                @endif

                {{ $slot }}
            </main>
            <footer class="mt-auto w-full border-t border-slate-200 bg-white px-4 py-3 text-xs text-slate-500 sm:px-6 lg:px-8 print:hidden">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <span>{{ config('app.name') }}</span>
                    <a href="https://appixen.com" target="_blank" rel="noopener noreferrer" class="hover:text-slate-700 hover:underline">https://appixen.com</a>
                </div>
            </footer>
        </div>
    </div>

    <div x-data="toastRegion()" x-on:notify.window="show($event.detail)" x-cloak
         class="fixed bottom-4 right-4 z-[60] flex w-full max-w-xs flex-col gap-2 print:hidden">
        <template x-for="toast in toasts" :key="toast.id">
            <div class="rounded-xl px-4 py-3 text-sm font-medium text-white shadow-lg ring-1"
                 :class="toast.type === 'error' ? 'bg-red-600 ring-red-700' : 'bg-emerald-600 ring-emerald-700'"
                 x-text="toast.message"></div>
        </template>
    </div>

    <script>
        function toastRegion() {
            return {
                toasts: [],
                show(detail) {
                    const id = Date.now() + Math.random();
                    this.toasts.push({ id, type: detail.type, message: detail.message });
                    setTimeout(() => {
                        this.toasts = this.toasts.filter((toast) => toast.id !== id);
                    }, 4000);
                },
            };
        }
    </script>
    <div x-data="toasts()" x-init="init()" class="fixed bottom-4 right-4 z-[80] flex w-full max-w-xs flex-col gap-2 print:hidden">
        <template x-for="t in items" :key="t.id">
            <div class="rounded-xl px-4 py-3 text-sm font-medium text-white shadow-lg ring-1"
                 :class="t.type === 'error' ? 'bg-red-600 ring-red-700' : 'bg-emerald-600 ring-emerald-700'"
                 x-text="t.message"></div>
        </template>
    </div>
    <script src="{{ asset('js/pwa.js') }}" defer></script>
</body>
</html>
