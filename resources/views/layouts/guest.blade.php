<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0b1220">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
            <div class="flex flex-col items-center gap-3 mb-6 text-center">
                <a href="/" class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-600 text-black shadow-lg shadow-brand-600/40 text-xl font-bold">
                        {{ mb_strtoupper(mb_substr(config('app.name', 'L'), 0, 1)) }}
                    </span>
                    <span class="text-2xl font-bold text-black drop-shadow">{{ config('app.name', 'Laravel') }}</span>
                </a>
                <p class="text-sm text-slate-300">Restaurant operations, made simple.</p>
            </div>

            <div class="w-full sm:max-w-md glass-strong px-6 py-8 sm:rounded-3xl">
                {{ $slot }}
            </div>
            <div class="mt-6 text-xs text-slate-500 flex gap-3">
                <a href="{{ route('legal.privacy') }}" class="hover:underline">Privacy</a>
                <a href="{{ route('legal.terms') }}" class="hover:underline">Terms</a>
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-cookie-settings'))" class="hover:underline">Cookie settings</button>
            </div>
        </div>
        @include('components.cookie-banner')
    </body>
</html>
