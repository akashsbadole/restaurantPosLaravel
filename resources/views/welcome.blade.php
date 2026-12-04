<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name', 'Appixen POS') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans antialiased">

<!-- Skip link for accessibility -->
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:bg-blue-600 focus:text-white focus:z-50">Skip to main content</a>

<main id="main" class="pt-20">

    <!-- ========================================== -->
    <!-- 1. Sticky Nav -->
    <!-- ========================================== -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-white/90 border-y border-blue-300 dark:border-blue-600/20 backdrop-blur-lg transition-colors" aria-label="Main navigation">
        <div class="max-w-7xl mx-auto flex items-center justify-between px-6 h-16">

            <!-- Logo -->
            <a href="/" class="flex items-center gap-2">
                <span class="self-center text-blue-600 font-bold text-xl tracking-tighter">Appixen</span>
                <span class="w-6 h-6 rounded-full bg-blue-500 flex items-center justify-center">
                    <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 01-4 4v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5a2 2 0 012 4v5a4 4 0 004 4v-5a2 2 0 012-2zM4 13a4 4 0 014-4h5a2 2 0 012 2v5a2 2 0 01-2 2H8a2 2 0 01-2-2v-5a4 4 0 00-4-4z"/>
                    </svg>
                </span>
                <span class="self-center text-sm text-neutral-600">POS</span>
            </a>

            <!-- Nav Links -->
            <div class="hidden md:flex items-center gap-8">
                <a href="#features" class="text-neutral-700 hover:text-blue-600 transition-colors font-medium">Features</a>
                <a href="#pricing" class="hover:text-blue-600 transition-colors font-medium">Pricing</a>
                <a href="#security" class="hover:text-blue-600 transition-colors font-medium">Security</a>
                <a href="#docs" class="hover:text-blue-600 transition-colors font-medium">Docs</a>
            </div>

            <!-- CTA & Auth Buttons -->
            <div class="flex items-center gap-3">
                <!-- Sign in ghost button -->
                <a href="{{ route('login') }}" class="glass-btn glass-btn-blue text-blue-500 font-medium px-4 py-2 rounded-full border border-blue-300 text-blue-400 dark:border-blue-600 dark:text-blue-300 transition-colors hover:bg-blue-50 dark:hover:bg-blue-100">
                    Sign in
                </a>
                <!-- Start free trial primary button -->
                <a href="#contact" class="glass-btn glass-btn-primary text-sm font-medium px-4 py-2 rounded-full transition-colors hover:bg-blue-100 dark:hover:bg-blue-900">
                    Start free trial
                </a>
            </div>

            <!-- Hamburger menu for mobile -->
            <button class="md:hidden flex flex-col gap-1 p-2" aria-label="Open menu">
                <span class="h-full bg-blue-600 rounded-full w-6 transition-transform duration-300" :class="{ 'rotate-45': menuOpen, 'scale-0': !menuOpen }" @click="menuOpen = !menuOpen"></span>
                <span class="h-full bg-blue-600 rounded-full w-6 transition-transform duration-300" :class="{ 'opacity-0': menuOpen, 'scale-1': !menuOpen }" @click="menuOpen = !menuOpen"></span>
                <span class="h-full bg-blue-600 rounded-full w-6 transition-transform duration-300" :class="{ 'rotate--45': menuOpen, 'scale-0': !menuOpen }" @click="menuOpen = !menuOpen"></span>
            </button>
        </div>
    </nav>

    <!-- Mobile menu (slide-over) -->
    <div class="fixed inset-0 z-40 bg-white hidden" :class="{ 'block': menuOpen }" @click.away="menuOpen = false">
        <div class="flex flex-col h-full p-8 pt-20 gap-6">
            <a href="/" class="text-blue-600 font-bold text-xl mb-6">Appixen POS</a>
            <a href="#features" class="block py-3 rounded hover:bg-blue-50 dark:hover:bg-blue-950 transition-colors">Features</a>
            <a href="#pricing" class="py-3 rounded hover:bg-blue-50 dark:hover:bg-blue-950 transition-colors">Pricing</a>
            <a href="#security" class="py-3 rounded hover:bg-blue-50 dark:hover:bg-blue-950 transition-colors">Security</a>
            <a href="#docs" class="py-3 rounded hover:bg-blue-50 dark:hover:bg-blue-950 transition-colors">Docs</a>
            <div class="mt-8 pt-8 border-t border-neutral-200">
                <a href="{{ route('login') }}" class="text-blue-600 font-medium block py-3 rounded hover:bg-blue-50 dark:hover:bg-blue-950 transition-colors">Sign in</a>
                <a href="#contact" class="w-full bg-blue-600 text-black text-medium py-3 rounded hover:bg-blue-500 transition-colors mt-3">Start free trial</a>
            </div>
        </div>
    </div>

    <main id="main" class="pt-24 pb-8">

        <!-- ========================================== -->
        <!-- 2. Hero Section -->
        <!-- ========================================== -->
        <section class="py-24 md:py-32 relative overflow-hidden" aria-labelledby="hero-heading">
            <div class="max-w-7xl mx-auto px-6 grid lg:grid-cols-2 gap-12 items-center">

                <!-- Hero Content -->
                <div>
                    <p class="text-blue-600 text-sm font-medium uppercase tracking-wider mb-4">Appixen POS</p>
                    <h1 id="hero-heading" class="text-4xl md:text-5xl lg:text-6xl font-bold text-neutral-900 leading-tight mb-6 animate-hero-title">
                        Every order, table and rupee in one place
                    </h1>
                    <p class="text-neutral-600 text-lg leading-relaxed mb-8 max-w-xl animate-hero-text">
                        Billing, kitchen display, inventory and a QR menu for guests. Built for restaurants of every size, in your language.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-3 mb-6 animate-hero-cta">
                        <!-- Primary CTA -->
                        <a href="#contact" class="glass-btn glass-btn-primary flex-1 text-sm font-medium px-6 py-3 rounded-full transition-colors hover:bg-blue-100 dark:hover:bg-blue-900">
                            Start 14-day free trial, no card needed
                        </a>
                        <!-- Secondary CTA -->
                        <a href="#book-demo" class="glass-btn glass-btn-blue flex-1 text-blue-500 font-medium px-6 py-3 rounded-full border border-blue-300 text-blue-400 dark:border-blue-600 dark:hover:bg-blue-50 dark:hover:text-blue-400 transition-colors">
                            Book a demo
                        </a>
                    </div>

                    <!-- Trust line -->
                    <p class="text-neutral-500 text-sm mt-4">
                        Your data stays yours. Export or delete it anytime.
                    </p>
                </div>

                <!-- Product Screenshot (right side) -->
                <div class="relative self-center animate-hero-float">
                    <div class="relative rounded-xl overflow-hidden shadow-lg">
                        <img src="https://images.unsplash.com/photo-1519389950473-47ba0277781c?w=800&h=500&fit=crop" alt="Appixen POS dashboard screenshot showing order management, kitchen display, and inventory" class="w-full h-64 object-cover">
                        <!-- Blue accent overlay -->
                        <div class="absolute -inset-2 rounded-2xl opacity-10 bg-blue-500 rotate-6"></div>
                    </div>
                </div>
            </div>

            <!-- Pulse indicator -->
            <div class="absolute -inset-48 -bottom-48 -left-48 bg-blue-500 opacity-5 rounded-3xl animate-pulse-slow"></div>

            <!-- Stat strip / logos -->
            <div class="mt-16 md:mt-0 absolute right-6 bottom-6 flex items-center gap-6 text-neutral-500 text-sm">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0l7.89-5.26a2 2 0 012.22 0L21 8M5 19a2 2 0 002 2h6a2 2 0 002-2V5a2 2 0 00-2-2h-6a2 2 0 00-2 2v14z"/>
                    </svg>
                    <span>Trusted by 200+ restaurants</span>
                </div>
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0l7.89-5.26a2 2 0 012.22 0L21 8M5 19a2 2 0 002 2h6a2 2 0 002-2V5a2 2 0 00-2-2h-6a2 2 0 00-2 2v14z"/>
                    </svg>
                    <span>99.9% uptime</span>
                </div>
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0l7.89-5.26a2 2 0 012.22 0L21 8M5 19a2 2 0 002 2h6a2 2 0 00-2-2h-6a2 2 0 00-2 2v14z"/>
                    </svg>
                    <span>Free trial available</span>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 3. Feature Grid (cards with hover animations) -->
        <!-- ========================================== -->
        <section id="features" class="py-24 md:py-32 border-y border-blue-300 dark:border-blue-600/20">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-12">
                    <p class="text-blue-600 text-sm font-medium uppercase tracking-wider mb-3">Features</p>
                    <h2 class="text-3xl font-bold text-neutral-900 mb-2">Everything you need</h2>
                    <p class="text-neutral-500 max-w-2xl mx-auto">Running a restaurant is hard. Managing it shouldn't be.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">

                    <!-- POS Billing Card -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg hover:translate-y-2 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center mb-4 group-hover:text-blue-600 transition-colors">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 17.532A5.5 5.5 0 1118 11H5.207a.75.75 0 00-.354.853l-1.228 2.455c-.077.153-.108.326-.05.482l1.525 3.05a.75.75 0 001.122 0l1.525-3.05c.058-.15.157-.282.314-.387a5.5 5.5 0 011.025-.77l2.375-1.75a5.5 5.5 0 01.521-.272.75.75 0 00.074-.55L16.75 5.25a.75.75 0 00-.605-.65l-1.585 1.585a.75.75 0 00-.055.853l1.228 2.455z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-neutral-900 mb-1">POS Billing</h3>
                        <p class="text-neutral-600 text-sm">Fast and accurate billing at the counter</p>
                        <a href="#" class="text-blue-600 text-sm font-medium underline underline-offset-4 hover:underline">Learn more</a>
                    </article>

                    <!-- Kitchen Display Card -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg hover:translate-y-2 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center mb-4 group-hover:text-blue-600 transition-colors">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4v.01M21 21l-6-6m0 0l6-6m-6 6l6 6"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-neutral-900 mb-1">Kitchen Display</h3>
                        <p class="text-neutral-600 text-sm">Real-time order tickets for the kitchen</p>
                        <a href="#" class="text-blue-600 text-sm font-medium underline underline-offset-4 hover:underline">Learn more</a>
                    </article>

                    <!-- Inventory Card -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg hover:translate-y-2 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center mb-4 group-hover:text-blue-600 transition-colors">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4v.01m7.072-3.016A8 8 0 118.926 7.926 7.988 7.988 0 0012 16a7.988 7.988 0 017.072-4.998z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7a1 1 0 011 1h3m-3 0a1 1 0 001-1h3m-3-3v9m0-3v9"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-neutral-900 mb-1">Inventory &amp; Food Cost</h3>
                        <p class="text-neutral-600 text-sm">Track stock, reduce waste, control costs</p>
                        <a href="#" class="text-blue-600 text-sm font-medium underline underline-offset-4 hover:underline">Learn more</a>
                    </article>

                    <!-- QR Menu Card -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg hover:translate-y-2 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center mb-4 group-hover:text-blue-600 transition-colors">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12l4-4m0 0l4 4m-4-4l-4 4m6 12l6-6m0 0l-6 6m6-6l-6-6m7.5-7.5a7.5 7.5 0 10-15 0 7.5 7.5 0 0015 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.79 5.091a4.5 4.5 0 015.66 3.43M8.79 5.091L13.82 1.725a4.5 4.5 0 00-.45-1.06M13.82 1.725L8.79 5.091a4.5 4.5 0 00-.45 1.06m4.75 5.658-.088.01m9.82 0l.038-.001M12 12l-4 .4A4.5 4.5 0 017.5 12.542m4.75 5.658-.088.01m9.82 0l.038-.001M12 12a3 3 0 110-6z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-neutral-900 mb-1">Guest QR Menu</h3>
                        <p class="text-neutral-600 text-sm">Mobile-first menu for customers</p>
                        <a href="#" class="text-blue-600 text-sm font-medium underline underline-offset-4 hover:underline">Learn more</a>
                    </article>

                    <!-- Reports Card -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg hover:translate-y-2 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center mb-4 group-hover:text-blue-600 transition-colors">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14m0-7h4m0-3a2 2 0 00-2-2H5a2 2 0 00-2 2v4m0 0a2 2 0 002 2h4a2 2 0 002-2zm0 0a2 2 0 002-2h4a2 2 0 002-2zm0 0a2 2 0 002-2h4a2 2 0 002-2v14m0-3a2 2 0 00-2-2H5a2 2 0 00-2 2v4m0 0zM9 9v6a2 2 0 002 2h2a2 2 0 002-2zm0 0l3.293-3.293a.5.5 0 01.707.708l-1.5 1.5a.5.5 0 01-.708 0L9 15v-6z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-neutral-900 mb-1">Reports &amp; Insights</h3>
                        <p class="text-neutral-600 text-sm">Data-driven decisions for your business</p>
                        <a href="#" class="text-blue-600 text-sm font-medium underline underline-offset-4 hover:underline">Learn more</a>
                    </article>

                    <!-- Multi-Branch Card -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg hover:translate-y-2 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center mb-4 group-hover:text-blue-600 transition-colors">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3vM12l.962-5.987H14.48a4.977 4.977 0 01.176.675l2.082 1.85a3.133 3.133 0 01-.463 2.363l.5 2.532a2.067 2.067 0 01-.153.351l1.857.278a4.766 4.766 0 001.095 1.518l-.057.372c.53.868.878 1.807 1.157 2.868.235 1.013.352 2.205.317 3.248a1 1 0 10.95-.25l3.346-1.822L23 13l-3.668-.846a4.976 4.976 0 01-.665-1.087l-.495.308-.427.675a13.977 13.977 0 00-.357.912c-.024.213-.057.426-.08 6.347a.5.5 0 00.37 1.39l2.06 1.887c.053.18.106.36.16.54a2.286 2.286 0 01-.16 1.23l-.368.318.637 1.565a3.108 3.108 0 00.432.918l.346 1.315c.037.15.066.307.074.469.01.02.018.042.024.065.006.025.006.05.006.076zM12 9.083c1.612 0 3.058-.065 4.518-.183a8.052 8.052 0 002.332-1.888.5.5 0 01.418-.197c.165-.063.338-.127.519-.198a7.975 7.975 0 011.888-1.053c.118-.077.235-.154.351-.233.108-.08.215-.161.313-.241.098-.08.195-.161.288-.243.036-.025.067-.052.088-.08.02-.028.036-.058.036-.088 0-.03-.008-.06-.012-.09-.004-.022-.008-.046-.012-.07Z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-neutral-900 mb-1">Multi-Branch</h3>
                        <p class="text-neutral-600 text-sm">Manage every branch from one dashboard</p>
                        <a href="#" class="text-blue-600 text-sm font-medium underline underline-offset-4 hover:underline">Learn more</a>
                    </article>

                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 4. How It Works (3 steps) -->
        <!-- ========================================== -->
        <section class="py-24 md:py-32 position-relative">
            <div class="absolute -inset-1 bg-white blur-sm opacity-80 -z-10 rounded-3xl opacity-60"></div>
            <div class="relative grid grid-cols-1 md:grid-cols-3 gap-6 pt-8">

                <div class="flex flex-col items-center text-center rounded-2xl bg-white p-6 border border-blue-300 hover:shadow-lg transition-shadow duration-300">
                    <div class="w-14 h-14 rounded-full bg-blue-50 flex items-center justify-center mb-4">
                        <svg class="w-7 h-7 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5m0 0l-9-5m9 5H3"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-medium text-neutral-900 mb-2">Start selling</h3>
                    <p class="text-neutral-600 text-sm">Set up your restaurant profile in minutes</p>
                </div>

                <div class="flex flex-col items-center text-center rounded-2xl bg-white p-6 border border-blue-300 hover:shadow-lg transition-shadow duration-300">
                    <div class="w-14 h-14 rounded-full bg-blue-50 flex items-center justify-center mb-4">
                        <svg class="w-7 h-7 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5m0 0l-9-5m9 5H3"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-medium text-neutral-900 mb-2">Set up menu</h3>
                    <p class="text-neutral-600 text-sm">Import menu or use our starter templates</p>
                </div>

                <div class="flex flex-col items-center text-center rounded-2xl bg-white border border-blue-300 hover:shadow-lg transition-shadow duration-300">
                    <div class="w-14 h-14 rounded-full bg-blue-50 flex items-center justify-center mb-4">
                        <svg class="w-7 h-7 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5m0 0l-9-5m9 5H3"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-medium text-neutral-900 mb-2">Get insights</h3>
                    <p class="text-neutral-600 text-sm">Review reports and optimize your business</p>
                </div>

            </div>
        </section>

        <!-- ========================================== -->
        <!-- 5. Social Proof (Testimonials) -->
        <!-- ========================================== -->
        <section class="py-24 md:py-32 border-y border-blue-300 dark:border-blue-600/20">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-12">
                    <p class="text-blue-600 text-sm font-medium uppercase tracking-wider mb-3">Social proof</p>
                    <h2 class="text-3xl font-bold text-neutral-900 mb-2">Restaurants love us</h2>
                    <p class="text-neutral-500 max-w-2xl mx-auto">Join thousands of restaurant owners who've transformed their business.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    <!-- Testimonial 1 -->
                    <article class="rounded-2xl bg-white p-6 hover:shadow-lg transition-shadow duration-300">
                        <div class="flex gap-4 mb-4">
                            <div class="w-10 h-10 rounded-2xl bg-blue-50 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 01-4 4v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5a2 2 0 012 4v5a4 4 0 004 4v-5a2 2 0 012-2zM4 13a4 4 0 014-4h5a2 2 0 012 2v5a2 2 0 01-2 2H8a2 2 0 01-2-2v-5a4 4 0 00-4-4z"/>
                                    <circle cx="9" cy="9" r="4"/>
                                </svg>
                            </div>
                            <blockquote class="text-neutral-700">
                                <p class="font-medium">"Appixen POS transformed how I run my restaurant. The kitchen display and inventory features are exactly what we needed."</p>
                                <footer class="mt-2 text-blue-500">- Rajesh, Owner</footer>
                            </blockquote>
                        </div>
                        <div class="text-right">
                            <p class="text-blue-500 font-medium">Bangalore</p>
                            <div class="mt-1 flex">
                                <svg class="w-3 h-3 fill-blue-500" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span class="ml-1 text-neutral-500">4.8</span>
                            </div>
                        </div>
                    </article>

                    <!-- Testimonial 2 -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg transition-shadow duration-300">
                        <div class="flex gap-4 mb-4">
                            <div class="w-10 h-10 rounded-2xl bg-blue-50 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 01-4 4v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5a2 2 0 012 4v5a4 4 0 004 4v-5a2 2 0 012-2zM4 13a4 4 0 014-4h5a2 2 0 012 2v5a2 2 0 01-2 2H8a2 2 0 01-2-2v-5a4 4 0 00-4-4z"/>
                                    <circle cx="9" cy="9" r="4"/>
                                </svg>
                            </div>
                            <blockquote class="text-neutral-700">
                                <p class="font-medium">"The multi-branch dashboard saves me hours every week. I can monitor all my locations from one screen."</p>
                                <footer class="mt-2 text-blue-500">- Priya, Chain Owner</footer>
                            </blockquote>
                        </div>
                        <div class="text-right">
                            <p class="text-blue-500 font-medium">Mumbai</p>
                            <div class="mt-1 flex">
                                <svg class="w-3 h-3 fill-blue-500" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span class="ml-1 text-neutral-500">4.8</span>
                            </div>
                        </div>
                    </article>

                    <!-- Testimonial 3 -->
                    <article class="group rounded-2xl bg-white p-6 hover:shadow-lg transition-shadow duration-300">
                        <div class="flex gap-4 mb-4">
                            <div class="w-10 h-10 rounded-2xl bg-blue-50 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 01-4 4v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5a2 2 0 012 4v5a4 4 0 004 4v-5a2 2 0 012-2zM4 13a4 4 0 014-4h5a2 2 0 012 2v5a2 2 0 01-2 2H8a2 2 0 01-2-2v-5a4 4 0 00-4-4z"/>
                                    <circle cx="9" cy="9" r="4"/>
                                </svg>
                            </div>
                            <blockquote class="text-neutral-700">
                                <p class="font-medium">"The QR menu increased our table turnover by 25%. Our customers love the digital experience."</p>
                                <footer class="mt-2 text-blue-500">- Carlos, Owner</footer>
                            </blockquote>
                        </div>
                        <div class="text-right">
                            <p class="text-blue-500 font-medium">Delhi</p>
                            <div class="mt-1 flex">
                                <svg class="w-3 h-3 fill-blue-500" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span class="ml-1 text-neutral-500">4.8</span>
                            </div>
                        </article>

                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 6. Pricing Preview (3 plan cards inline) -->
        <!-- ========================================== -->
        <section id="pricing" class="py-24 md:py-32 relative overflow-x hidden">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-12">
                    <p class="text-blue-600 text-sm font-medium uppercase tracking-wider mb-3">Pricing</p>
                    <h2 class="text-3xl font-bold text-neutral-900 mb-2">Simple, transparent pricing</h2>
                    <p class="text-neutral-500 max-w-2xl mx-auto">Clear plans for restaurants of every size</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    <!-- Free Plan Card -->
                    <article class="rounded-2xl bg-white p-6 relative overflow-hidden">
                        <span class="absolute top-4 right-4 text-xs text-blue-500 font-medium">Free</span>
                        <h3 class="text-xl font-medium text-neutral-900 mb-2">Free</h3>
                        <p class="text-neutral-600 text-base mb-6">Single shop testing the waters</p>

                        <ul class="space-y-3 text-left text-neutral-700 text-sm">
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>1 branch</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>30 menu items</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>1 user</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>QR menu</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Basic reports</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Community support</span>
                            </li>
                        </ul>

                        <a href="#contact" class="mt-6 w-full glass-btn glass-btn-blue text-blue-500 font-medium px-6 py-3 rounded-full border border-blue-400 text-blue-300 transition-colors hover:bg-blue-100 dark:hover:bg-blue-200">
                            Start 14-day trial
                        </a>
                    </article>

                    <!-- Pro Plan Card -->
                    <article class="rounded-2xl bg-white p-6 relative overflow-hidden">
                        <span class="absolute top-4 right-4 text-xs text-blue-500 font-medium">Pro</span>
                        <h3 class="text-xl font-medium text-neutral-900 mb-2">Pro</h3>
                        <p class="text-neutral-600 text-base mb-6">Growing single restaurants</p>

                        <div class="mb-6">
                            <p class="text-blue-600 font-medium text-sm mb-1">₹1,499 <span class="text-neutral-500 text-sm monthly">/ month</span></p>
                            <p class="text-neutral-500 text-sm line-through">₹1,999 / month</p>
                        </div>

                        <p class="text-neutral-600 dark:text-neutral-400 text-sm mb-4">Annual billing = 2 months free</p>

                        <ul class="space-y-2 text-left text-neutral-700 text-sm">
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>1 branch</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Unlimited menu</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>5 users</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Kitchen display</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Inventory</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>All reports</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>WhatsApp orders</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Email support</span>
                            </li>
                        </ul>

                        <a href="#contact" class="mt-6 w-full glass-btn glass-btn-primary text-xs font-medium px-6 py-3 rounded-full transition-colors hover:bg-blue-100 dark:hover:bg-blue-900">
                            Start 14-day trial
                        </a>
                    </article>

                    <!-- Business Plan Card -->
                    <article class="rounded-2xl bg-white p-6 relative overflow-hidden">
                        <span class="absolute top-4 right-4 text-xs text-blue-500 font-medium">Business</span>
                        <h3 class="text-xl font-medium text-neutral-900 mb-2">Business</h3>
                        <p class="text-neutral-600 text-base mb-6">Multi-branch and chains</p>

                        <div class="mb-6">
                            <p class="text-blue-600 font-medium text-sm mb-1">₹3,999 <span class="text-neutral-500 text-sm monthly">/ month</span></p>
                            <p class="text-neutral-500 text-sm line-through">₹4,999 / month</p>
                        </div>

                        <p class="text-neutral-600 dark:text-neutral-400 text-sm mb-4">Annual billing = 2 months free</p>

                        <p class="text-neutral-500 text-sm mb-4">5 branches included (₹399 each extra)</p>

                        <ul class="space-y-2 text-left text-neutral-700 text-sm">
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>5 branches included</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Unlimited users</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>AI analyst</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-3.5 h-3.5 text-blue-500 mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/>
                                </svg>
                                <span>Priority support</span>
                            </li>
                        </ul>

                        <a href="#contact" class="mt-6 w-full glass-btn glass-btn-primary text-xs font-medium px-6 py-3 rounded-full transition-colors hover:bg-blue-100 dark:hover:bg-blue-900">
                            Start 14-day trial
                        </a>
                    </article>

                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 7. Security Strip -->
        <!-- ========================================== -->
        <section class="py-12 bg-blue-50" style="background: #eff6ff;">
            <div class="max-w-7xl mx-auto px-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

                    <div>
                        <div class="w-10 h-10 rounded-2xl bg-blue-100 flex items-center justify-center mb-4">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 13v3m4 0V5a2 2 0 012 2h.01M3 12a9 9 0 1018 0 9.75 9.75 0 00-2.623 6.449l.003.008zm7.184 5.228a5.985 5.985 0 01-.301 1.788l-.053.118a6 6 0 01-1.635 3.173l-.037.086c-.16.36-.37.687-.61.993a3.996 3.996 0 01-.772.31l-.078.088c-.21.06-.43.09-.65.099l-.009.012c-.38.03-.68.055-.89.057a5.998 5.998 0 01-1.221-.1zM9 10a1 1 0 011-1h4a1 1 0 110 2h-4a1 1 0 01-1-1zm.996-3.955a6.988 6.988 0 011.68 1.44l.008.008c.096.038.182.076.26.115.05.028.09.067.114.113.018.032.026.018.032.018z"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-neutral-900 mb-1">Encryption</h4>
                        <p class="text-neutral-900 text-sm">All data encrypted at rest and in transit</p>
                    </div>

                    <div>
                        <div class="w-10 h-10 rounded-2xl bg-blue-100 flex items-center justify-center mb-4">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 01-4 4v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5a2 2 0 012 4v5a4 4 0 004 4v-5a2 2 0 012-2zM4 13a4 4 0 014-4h5a2 2 0 012 2v5a2 2 0 01-2 2H8a2 2 0 01-2-2v-5a4 4 0 00-4-4z"/>
                                <circle cx="9" cy="9" r="4"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-neutral-900 mb-1">Role-based access</h4>
                        <p class="text-neutral-900 text-sm">Granular permissions for staff roles</p>
                    </div>

                    <div>
                        <div class="w-10 h-10 rounded-2xl bg-blue-100 flex items-center justify-center mb-4">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4v.01M21 21l-6-6m0 0l6-6m-6 6l6 6"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-neutral-900 mb-1">Daily backups</h4>
                        <p class="text-neutral-900 text-sm">Automatic daily data backups</p>
                    </div>

                    <div>
                        <div class="w-10 h-10 rounded-2xl bg-blue-100 flex items-center justify-center mb-4">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 10h.01M20 9l-3 3m-3-3l-3 3m9 11l.003-.003m1.062-.062M15 15l.003-.003m3.086-.086l-.003.003M15 15l-.003.003"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-neutral-900 mb-1">Data export</h4>
                        <p class="text-neutral-900 text-sm">Export your data anytime</p>
                    </div>

                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 8. FAQ Accordion -->
        <!-- ========================================== -->
        <section class="py-24 md:py-32 border-y border-blue-300 dark:border-blue-600/20">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-12">
                    <p class="text-blue-600 text-sm font-medium uppercase tracking-wider mb-3">FAQ</p>
                    <h2 class="text-3xl font-bold text-neutral-900 mb-2">Frequently asked questions</h2>
                    <p class="text-neutral-500 max-w-2xl mx-auto">Can't find what you're looking for? Contact us.</p>
                </div>

                <div class="space-y-2">

                    <!-- FAQ 1 -->
                    <details class="rounded-2xl bg-white p-6">
                        <summary class="flex items-center justify-between py-3 cursor-pointer font-medium text-neutral-900">
                            How long is the free trial?
                            <svg class="w-4 h-4 transform transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </summary>
                        <div class="text-neutral-600 text-sm">
                            <p>Our free trial is 14 days, giving you plenty of time to explore all Pro features. No credit card required.</p>
                        </div>
                    </details>

                    <!-- FAQ 2 -->
                    <details class="rounded-2xl bg-white p-6">
                        <summary class="flex items-center justify-between py-3 cursor-pointer font-medium text-neutral-900">
                            Do I need a credit card for the trial?
                            <svg class="w-4 h-4 transform transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </summary>
                        <div class="text-neutral-600 text-sm">
                            <p>No credit card is required for the 14-day free trial. You can upgrade anytime before the trial ends.</p>
                        </div>
                    </details>

                    <!-- FAQ 3 -->
                    <details class="rounded-2xl bg-white p-6">
                        <summary class="flex items-center justify-between py-3 cursor-pointer font-medium text-neutral-900">
                            What hardware do I need?
                            <svg class="w-4 h-4 transform transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </summary>
                        <div class="text-neutral-600 text-sm">
                            <p>No special hardware required. Appixen POS runs on any device with a web browser - tablet, desktop, or mobile.</p>
                        </div>
                    </details>

                    <!-- FAQ 4 -->
                    <details class="rounded-2xl bg-white p-6">
                        <summary class="flex items-center justify-between py-3 cursor-pointer font-medium text-neutral-900">
                            Can I use it offline?
                            <svg class="w-4 h-4 transform transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </summary>
                        <div class="text-neutral-600 text-sm">
                            <p>Core features work offline. Changes sync automatically when connectivity is restored.</p>
                        </div>
                    </details>

                    <!-- FAQ 5 -->
                    <details class="rounded-2xl bg-white p-6">
                        <summary class="flex items-center justify-between py-3 cursor-pointer font-medium text-neutral-900">
                            What is your refund policy?
                            <svg class="w-4 h-4 transform transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </summary>
                        <div class="text-neutral-600 text-sm">
                            <p>We do not offer refunds, but you can cancel your subscription at any time before the next billing cycle.</p>
                        </div>
                    </details>

                </div>
            </div>
        </section>

    </main>
</main>
</body>
</html>