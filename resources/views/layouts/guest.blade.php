<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-[#1a1a1a] antialiased bg-[#ffffff]">
    <div class="min-h-screen flex items-center justify-center px-4 pt-6 sm:pt-0">
        <div class="w-full sm:max-w-[1160px] flex flex-col lg:flex-row gap-8 items-center justify-center">
            <!-- Left: Login -->
            <div
                class="px-8 py-10 sm:rounded-[24px] border border-[#e5e5e9] bg-white shadow-sm w-full lg:w-[420px] shrink-0 flex flex-col">
                <div class="flex flex-col items-center gap-4 mb-8 text-center">
                    <a href="/" class="flex items-center gap-3">
                        <span
                            class="inline-flex h-12 w-12 items-center justify-center rounded-[20px] bg-[#0a84ff] text-white shadow-lg shadow-blue-500/30 text-xl font-bold">
                            {{ mb_strtoupper(mb_substr(config('app.name', 'L'), 0, 1)) }}
                        </span>
                        <span class="text-2xl font-extrabold text-[#1a1a1a] tracking-tight"
                            translate="no">{{ config('app.name', 'Laravel') }}</span>
                    </a>
                    <p class="text-sm text-[#52525b]">Restaurant operations, made simple.</p>
                </div>

                <div class="min-w-0">{{ $slot }}</div>

                <div class="mt-8 pt-6 border-t border-[#e5e5e9] flex justify-center gap-5 text-xs text-[#888888]">
                    @php $locs = ['en'=>'English','mr'=>'मराठी','hi'=>'हिंदी']; $cur = app()->getLocale(); $next = array_values(array_keys($locs))[(array_search($cur,array_keys($locs))+1)%3]; @endphp
                    <a href="{{ route('locale.switch', ['locale' => $next]) }}"
                        class="whitespace-nowrap hover:underline hover:text-[#0a84ff]">{{ $locs[$cur] }}</a>
                    <a href="{{ route('legal.privacy') }}"
                        class="whitespace-nowrap hover:underline hover:text-[#0a84ff] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0a84ff]">Privacy</a>
                    <a href="{{ route('legal.terms') }}"
                        class="whitespace-nowrap hover:underline hover:text-[#0a84ff] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0a84ff]">Terms</a>
                    <a href="#" onclick="window.dispatchEvent(new CustomEvent('open-cookie-settings')); return false;"
                        class="whitespace-nowrap hover:underline hover:text-[#0a84ff] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0a84ff]">Cookie
                        settings</a>
                </div>
            </div>

            <!-- Right: Features -->
            <div class="space-y-5 w-full lg:w-[480px] shrink-0">
                <div class="text-center">
                    <h1 class="text-2xl font-extrabold text-[#1a1a1a] tracking-tight">Everything you need to run your
                        restaurant</h1>
                    <p class="mt-3 text-sm text-[#52525b]">Built for speed, reliability, and zero platform fees.</p>
                </div>

                <ul class="space-y-3 text-sm text-[#52525b]">
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">POS billing</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">Receipts &amp; PDF</span>
                    </li>
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">Menu &amp; categories</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">Orders &amp; flow</span>
                    </li>
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">Kitchen display</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">Live ticket board</span>
                    </li>
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">Inventory tracking</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">Low-stock alerts</span>
                    </li>
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">QR menu &amp; guest ordering</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">Table QR codes</span>
                    </li>
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">Reports &amp; sales insights</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">Revenue analytics</span>
                    </li>
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">Staff users &amp; roles</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">Permissions</span>
                    </li>
                    <li class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-[#f5f5f7] transition-colors">
                        <span class="h-2 w-2 rounded-full bg-[#0a84ff] shrink-0" aria-hidden="true"></span>
                        <span class="font-medium text-[#1a1a1a]">Restaurant settings</span>
                        <span class="text-xs text-[#888888] ml-auto whitespace-nowrap">GST, UPI, receipts</span>
                    </li>
                </ul>

            </div>
        </div>
    </div>
    @include('components.cookie-banner')
</body>

</html>