<!DOCTYPE html><html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Appixen POS - Restaurant &amp; Cafe Point of Sale</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'light-primary': '#0037B0',
        'light-on-primary': '#FFFFFF',
        'light-primary-container': '#1D4ED8',
        'light-on-primary-container': '#FFFFFF',
        'light-secondary': '#4D5B94',
        'light-on-secondary': '#FFFFFF',
        'light-secondary-container': '#E0E7FF',
        'light-on-secondary-container': '#1E3A8A',
        'light-tertiary': '#7F2500',
        'light-on-tertiary': '#FFFFFF',
        'light-tertiary-container': '#A73400',
        'light-on-tertiary-container': '#FFC9B7',
        'light-error': '#BA1A1A',
        'light-on-error': '#FFFFFF',
        'light-error-container': '#FFDAD6',
        'light-on-error-container': '#93000A',
        'light-background': '#FFFFFF',
        'light-on-background': '#111111',
        'light-surface': '#FFFFFF',
        'light-surface-dim': '#E5E7EB',
        'light-surface-bright': '#FFFFFF',
        'light-surface-container-lowest': '#FFFFFF',
        'light-surface-container-low': '#F8F9FA',
        'light-surface-container': '#F1F3F5',
        'light-surface-container-high': '#E9ECEF',
        'light-surface-container-highest': '#DEE2E6',
        'light-on-surface': '#111111',
        'light-surface-variant': '#E0E7FF',
        'light-on-surface-variant': '#4B5563',
        'light-outline': '#6B7280',
        'light-outline-variant': '#E5E7EB',
        'light-inverse-surface': '#111111',
        'light-inverse-on-surface': '#FFFFFF',
        'light-inverse-primary': '#93C5FD',
        'dark-primary': '#93C5FD',
        'dark-on-primary': '#002682',
        'dark-primary-container': '#1D4ED8',
        'dark-on-primary-container': '#FFFFFF',
        'dark-secondary': '#B7C4FF',
        'dark-on-secondary': '#1D2C63',
        'dark-secondary-container': '#35437B',
        'dark-on-secondary-container': '#E0E7FF',
        'dark-tertiary': '#FFB59C',
        'dark-on-tertiary': '#5C1900',
        'dark-tertiary-container': '#A73400',
        'dark-on-tertiary-container': '#FFC9B7',
        'dark-error': '#FFB4AB',
        'dark-on-error': '#690005',
        'dark-error-container': '#93000A',
        'dark-on-error-container': '#FFDAD6',
        'dark-background': '#111111',
        'dark-on-background': '#F9FAFB',
        'dark-surface': '#111111',
        'dark-surface-dim': '#0A0A0A',
        'dark-surface-bright': '#262626',
        'dark-surface-container-lowest': '#0A0A0A',
        'dark-surface-container-low': '#171717',
        'dark-surface-container': '#1F1F1F',
        'dark-surface-container-high': '#262626',
        'dark-surface-container-highest': '#333333',
        'dark-on-surface': '#F9FAFB',
        'dark-surface-variant': '#262626',
        'dark-on-surface-variant': '#D1D5DB',
        'dark-outline': '#9CA3AF',
        'dark-outline-variant': '#333333',
        'dark-inverse-surface': '#FFFFFF',
        'dark-inverse-on-surface': '#111111',
        'dark-inverse-primary': '#1D4ED8',
      },
      borderRadius: {
        'sm': '4px',
        'DEFAULT': '8px',
        'md': '12px',
        'lg': '16px',
        'xl': '24px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '72px',
        'page-margin': '32px',
      },
      fontFamily: {
        'display': ['"Poppins"', 'sans-serif'],
        'headline': ['"Poppins"', 'sans-serif'],
        'title': ['"Poppins"', 'sans-serif'],
        'body': ['"Poppins"', 'sans-serif'],
        'label': ['"Poppins"', 'sans-serif'],
        'mono': ['"DM Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['56px', { lineHeight: '62px', letterSpacing: '-1px', fontWeight: '600' }],
        'display-lg-mobile': ['32px', { lineHeight: '38px', letterSpacing: '-0.5px', fontWeight: '600' }],
        'headline-lg': ['40px', { lineHeight: '46px', letterSpacing: '-0.5px', fontWeight: '600' }],
        'headline-lg-mobile': ['28px', { lineHeight: '34px', letterSpacing: '-0.25px', fontWeight: '600' }],
        'headline-md': ['28px', { lineHeight: '34px', letterSpacing: '-0.25px', fontWeight: '600' }],
        'title-lg': ['20px', { lineHeight: '28px', letterSpacing: '0px', fontWeight: '600' }],
        'title-md': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
        'body-lg': ['18px', { lineHeight: '28px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['15px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['13px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0.1px', fontWeight: '600' }],
        'label-sm': ['12px', { lineHeight: '16px', letterSpacing: '0.25px', fontWeight: '500' }],
        'mono-lg': ['32px', { lineHeight: '38px', letterSpacing: '-0.5px', fontWeight: '500' }],
        'mono-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': '120ms',
        'surface-enter': '260ms',
        'surface-exit': '160ms',
      },
      transitionDelay: {
        'state-change': '0ms',
        'surface-enter': '0ms',
        'surface-exit': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
        'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
        'surface-exit': 'cubic-bezier(0.3, 0, 1, 1)',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
</script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=DM+Mono:wght@500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <style>.material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }</style>
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
  <div class="min-h-[1024px] flex flex-col" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- Top Site Navigation -->
    <header class="sticky top-0 z-30 bg-light-surface border-b border-light-outline-variant">
      <div class="max-w-7xl mx-auto px-gutter-lg lg:px-page-margin h-20 flex items-center justify-between gap-gutter-lg">
        <a href="#top" class="flex items-center gap-gutter-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary rounded-sm">
          <span class="w-8 h-8 rounded bg-light-inverse-surface text-light-inverse-on-surface inline-flex items-center justify-center">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">point_of_sale</span>
          </span>
          <span class="font-headline text-title-lg text-light-on-surface" data-design-text-token="title-lg">Appixen POS</span>
        </a>

        <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-gutter-xl">
          <a href="#features" class="font-label text-label-lg text-light-on-surface hover:text-light-primary transition-colors duration-state-change" data-design-text-token="label-lg">Features</a>
          <a href="#workflows" class="font-label text-label-lg text-light-on-surface hover:text-light-primary transition-colors duration-state-change" data-design-text-token="label-lg">Workflows</a>
          <a href="#about" class="font-label text-label-lg text-light-on-surface hover:text-light-primary transition-colors duration-state-change" data-design-text-token="label-lg">About Us</a>
          <a href="#pricing" class="font-label text-label-lg text-light-on-surface hover:text-light-primary transition-colors duration-state-change" data-design-text-token="label-lg">Pricing</a>
        </nav>

        <div class="flex items-center gap-gutter-md">
          <a href="{{ route('locale.switch', ['locale' => app()->getLocale() === 'mr' ? 'en' : 'mr']) }}" class="font-label text-label-lg text-light-on-surface hover:text-light-primary px-gutter-sm py-gutter-xs" data-design-text-token="label-lg">{{ app()->getLocale() === 'mr' ? 'मराठी' : 'English' }}</a>
          <a href="{{ route('login') }}" class="hidden sm:inline-flex font-label text-label-lg text-light-on-surface hover:text-light-primary px-gutter-sm py-gutter-xs" data-design-text-token="label-lg">Sign in</a>
          <!-- COMPONENT: button-primary -->
          <a href="{{ route('register') }}" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="inline-flex items-center justify-center gap-gutter-sm px-5 py-3 rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary">
            <span class="font-label text-label-lg" data-design-text-token="label-lg">Start Free Trial</span>
          </a>
        </div>
      </div>
    </header>

    <main id="top" class="flex-1">

      <!-- Hero Section (Editorial Split Hero) -->
      <section class="py-16 lg:py-section border-b border-light-outline-variant">
        <div class="max-w-7xl mx-auto px-gutter-lg lg:px-page-margin grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-center">
          <div class="lg:col-span-6 flex flex-col gap-gutter-lg">
            <div class="inline-flex items-center gap-gutter-sm self-start px-3 py-1 rounded-full bg-light-surface-container-low border border-light-outline-variant">
              <!-- COMPONENT: badge-dot -->
              <span data-component-id="badge-dot" data-component-type="badge" data-component-variant="dot" role="status" aria-label="Live system online" class="inline-block w-2 h-2 rounded-full bg-light-primary"></span>
              <span class="font-label text-label-sm text-light-on-surface" data-design-text-token="label-sm">Built for Indian restaurants, cafes &amp; QSRs</span>
            </div>

            <!-- COMPONENT: typography-display -->
            <h1 data-component-id="typography-display" data-component-type="typography" data-component-variant="display" data-design-text-token="display-lg" class="font-display text-display-lg-mobile md:text-display-lg text-light-on-surface text-balance">Run your restaurant billing, kitchen, and QR orders from one place.</h1>

            <!-- COMPONENT: typography-body -->
            <p data-component-id="typography-body" data-component-type="typography" data-component-variant="body" data-design-text-token="body-lg" class="font-body text-body-lg text-light-on-surface-variant max-w-prose text-pretty">Appixen POS brings POS billing, kitchen display, inventory, QR menu ordering, GST-ready receipts, and reports together for busy restaurant teams.</p>

            <div class="flex flex-wrap items-center gap-gutter-md">
              <!-- COMPONENT: button-primary -->
              <a href="{{ route('register') }}" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="inline-flex items-center justify-center gap-gutter-sm px-5 py-3 rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary">
                <span class="font-label text-label-lg" data-design-text-token="label-lg">Start 14-Day Free Trial</span>
              </a>

              <a href="{{ route('pricing') }}" data-component-id="button-secondary" data-component-type="button" data-component-variant="secondary" class="inline-flex items-center justify-center gap-gutter-sm px-5 py-3 rounded bg-light-surface text-light-on-surface border border-light-outline-variant hover:border-light-primary hover:text-light-primary transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary">
                <span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">sell</span>
                <span class="font-label text-label-lg" data-design-text-token="label-lg">View Pricing</span>
              </a>
            </div>

            <div class="pt-gutter-md border-t border-light-outline-variant grid grid-cols-3 gap-gutter-lg">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-mono text-title-lg text-light-on-surface tabular-nums" data-design-text-token="title-lg">POS</span>
                <span class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Fast billing &amp; receipts</span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-mono text-title-lg text-light-on-surface tabular-nums" data-design-text-token="title-lg">QR</span>
                <span class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Table menu ordering</span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-mono text-title-lg text-light-on-surface tabular-nums" data-design-text-token="title-lg">GST</span>
                <span class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Tax-ready invoices</span>
              </div>
            </div>
          </div>

          <div class="lg:col-span-6">
            <div class="rounded-lg overflow-hidden border border-light-outline-variant bg-light-surface-container-low">
              <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=1200&q=80" alt="Sleek black Appixen POS terminal on a white cafe counter" class="w-full aspect-video object-cover">
              <div class="p-gutter-lg bg-light-inverse-surface text-light-inverse-on-surface flex flex-wrap items-center justify-between gap-gutter-md">
                <div class="flex items-center gap-gutter-sm">
                  <span class="material-symbols-outlined text-title-lg text-dark-primary" aria-hidden="true">receipt_long</span>
                  <div class="flex flex-col">
                    <span class="font-label text-label-lg" data-design-text-token="label-lg">Counter #2 · Table 14 Synced</span>
                    <span class="font-body text-body-sm text-dark-on-surface-variant" data-design-text-token="body-sm">Offline queue active · 0ms local lag</span>
                  </div>
                </div>
                <span class="font-mono text-mono-md tabular-nums px-3 py-1 rounded bg-dark-surface-container-high text-dark-on-surface" data-design-text-token="mono-md">?485 Paid</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Interactive Workflow Slider Section -->
      <section id="workflows" class="py-16 lg:py-section bg-light-surface">
        <div class="max-w-7xl mx-auto px-gutter-lg lg:px-page-margin flex flex-col gap-gutter-xl">
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-gutter-lg">
            <div class="flex flex-col gap-gutter-sm max-w-2xl">
              <span class="font-label text-label-sm text-light-primary uppercase tracking-wider" data-design-text-token="label-sm">How it works</span>
              <h2 class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-on-surface text-balance" data-design-text-token="headline-lg">From counter billing to kitchen and QR orders.</h2>
            </div>
            <a href="{{ route('pricing') }}" class="font-label text-label-lg text-light-primary hover:underline inline-flex items-center gap-gutter-xs" data-design-text-token="label-lg">
              <span>See plans</span>
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
            </a>
          </div>

          <section id="pos-carousel" aria-label="POS Workflow Showcase" aria-roledescription="carousel" data-component-id="carousel-default" data-component-type="carousel" data-component-variant="default" class="w-full rounded-lg bg-light-surface-container-low border border-light-outline-variant p-gutter-lg lg:p-gutter-xl flex flex-col gap-gutter-lg">
            <div aria-live="polite" class="w-full">
              <div role="group" aria-roledescription="slide" aria-label="1 of 3" data-slide="0" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-center">
                <div class="lg:col-span-5 flex flex-col gap-gutter-md">
                  <span class="font-mono text-mono-md text-light-primary" data-design-text-token="mono-md">01 / POS Billing</span>
                  <h3 class="font-headline text-headline-md text-light-on-surface text-balance" data-design-text-token="headline-md">Fast counter billing with GST-ready receipts</h3>
                  <p class="font-body text-body-md text-light-on-surface-variant text-pretty" data-design-text-token="body-md">Create orders, apply tax settings, and print or share receipts. Built for quick service and dine-in counters.</p>
                  <ul class="flex flex-col gap-gutter-sm pt-gutter-xs">
                    <li class="flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">check_circle</span><span data-design-text-token="body-md">POS orders, receipts &amp; PDF receipts</span></li>
                    <li class="flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">check_circle</span><span data-design-text-token="body-md">GSTIN, UPI details &amp; tax configuration</span></li>
                  </ul>
                </div>
                <div class="lg:col-span-7">
                  <img src="https://images.unsplash.com/photo-1554118811-1e0d58224f24?auto=format&fit=crop&w=1200&q=80" alt="Restaurant counter billing" class="w-full aspect-video object-cover rounded-md border border-light-outline-variant">
                </div>
              </div>

              <div role="group" aria-roledescription="slide" aria-label="2 of 3" data-slide="1" hidden class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-center">
                <div class="lg:col-span-5 flex flex-col gap-gutter-md">
                  <span class="font-mono text-mono-md text-light-primary" data-design-text-token="mono-md">02 / Kitchen &amp; Inventory</span>
                  <h3 class="font-headline text-headline-md text-light-on-surface text-balance" data-design-text-token="headline-md">Keep kitchen and stock in sync</h3>
                  <p class="font-body text-body-md text-light-on-surface-variant text-pretty" data-design-text-token="body-md">Track live kitchen orders and manage inventory from the same admin. Reduce misses and stock surprises during rush hours.</p>
                  <ul class="flex flex-col gap-gutter-sm pt-gutter-xs">
                    <li class="flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">check_circle</span><span data-design-text-token="body-md">Kitchen display with live order flow</span></li>
                    <li class="flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">check_circle</span><span data-design-text-token="body-md">Inventory tracking &amp; order management</span></li>
                  </ul>
                </div>
                <div class="lg:col-span-7">
                  <img src="https://images.unsplash.com/photo-1556911220-bff31c812dba?auto=format&fit=crop&w=1200&q=80" alt="Kitchen operations" class="w-full aspect-video object-cover rounded-md border border-light-outline-variant">
                </div>
              </div>

              <div role="group" aria-roledescription="slide" aria-label="3 of 3" data-slide="2" hidden class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-center">
                <div class="lg:col-span-5 flex flex-col gap-gutter-md">
                  <span class="font-mono text-mono-md text-light-primary" data-design-text-token="mono-md">03 / QR Menu &amp; Reports</span>
                  <h3 class="font-headline text-headline-md text-light-on-surface text-balance" data-design-text-token="headline-md">Let guests order from QR and track performance</h3>
                  <p class="font-body text-body-md text-light-on-surface-variant text-pretty" data-design-text-token="body-md">Generate table QR menus, receive guest orders, and review reports to understand sales and operations.</p>
                  <ul class="flex flex-col gap-gutter-sm pt-gutter-xs">
                    <li class="flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">check_circle</span><span data-design-text-token="body-md">QR menu, table QR codes &amp; guest ordering</span></li>
                    <li class="flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">check_circle</span><span data-design-text-token="body-md">Reports, staff roles &amp; restaurant settings</span></li>
                  </ul>
                </div>
                <div class="lg:col-span-7">
                  <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1200&q=80" alt="Guests ordering at restaurant table" class="w-full aspect-video object-cover rounded-md border border-light-outline-variant">
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-gutter-md pt-gutter-md border-t border-light-outline-variant">
              <div role="group" aria-label="Slide controls" class="flex items-center gap-gutter-sm">
                <button type="button" data-slide-dot="0" aria-label="Slide 1" aria-current="true" class="w-8 h-2.5 rounded-full bg-light-primary transition-colors duration-state-change"></button>
                <button type="button" data-slide-dot="1" aria-label="Slide 2" aria-current="false" class="w-2.5 h-2.5 rounded-full bg-light-outline-variant hover:bg-light-outline transition-colors duration-state-change"></button>
                <button type="button" data-slide-dot="2" aria-label="Slide 3" aria-current="false" class="w-2.5 h-2.5 rounded-full bg-light-outline-variant hover:bg-light-outline transition-colors duration-state-change"></button>
              </div>
              <div class="flex items-center gap-gutter-sm">
                <button id="carousel-prev" type="button" aria-label="Previous slide" class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-light-surface border border-light-outline-variant text-light-on-surface hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
                  <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>
                </button>
                <button id="carousel-next" type="button" aria-label="Next slide" class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-light-surface border border-light-outline-variant text-light-on-surface hover:border-light-primary hover:text-light-primary transition-colors duration-state-change">
                  <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_forward</span>
                </button>
              </div>
            </div>
          </section>
        </div>
      </section>

      <!-- Features Section -->
      <section id="features" class="py-16 lg:py-section bg-light-surface-container-low border-y border-light-outline-variant">
        <div class="max-w-7xl mx-auto px-gutter-lg lg:px-page-margin flex flex-col gap-gutter-xl">
          <div class="flex flex-col gap-gutter-sm max-w-2xl">
            <span class="font-label text-label-sm text-light-primary uppercase tracking-wider" data-design-text-token="label-sm">Core Capabilities</span>
            <h2 class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-on-surface text-balance" data-design-text-token="headline-lg">Built around what Appixen POS actually does.</h2>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg items-stretch">
            <article data-component-id="card-elevated" data-component-type="card" data-component-variant="elevated" class="h-full p-gutter-xl rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col justify-between gap-gutter-lg">
              <div class="flex flex-col gap-gutter-md">
                <span class="w-11 h-11 rounded bg-light-surface-container-low border border-light-outline-variant text-light-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-title-lg" aria-hidden="true">point_of_sale</span></span>
                <h3 class="font-title text-title-lg text-light-on-surface" data-design-text-token="title-lg">POS &amp; Receipts</h3>
                <p class="font-body text-body-md text-light-on-surface-variant text-pretty" data-design-text-token="body-md">Take orders from the POS, manage order status, and generate receipts including PDF receipts.</p>
              </div>
              <a href="{{ route('register') }}" class="font-label text-label-lg text-light-primary hover:underline inline-flex items-center gap-gutter-xs" data-design-text-token="label-lg"><span>Start with POS</span><span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span></a>
            </article>

            <article data-component-id="card-elevated" data-component-type="card" data-component-variant="elevated" class="h-full p-gutter-xl rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col justify-between gap-gutter-lg">
              <div class="flex flex-col gap-gutter-md">
                <span class="w-11 h-11 rounded bg-light-surface-container-low border border-light-outline-variant text-light-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-title-lg" aria-hidden="true">qr_code_2</span></span>
                <h3 class="font-title text-title-lg text-light-on-surface" data-design-text-token="title-lg">QR Menu &amp; Guest Orders</h3>
                <p class="font-body text-body-md text-light-on-surface-variant text-pretty" data-design-text-token="body-md">Create table QR codes, share a digital menu, and let guests place orders directly from their table.</p>
              </div>
              <a href="{{ route('register') }}" class="font-label text-label-lg text-light-primary hover:underline inline-flex items-center gap-gutter-xs" data-design-text-token="label-lg"><span>Enable QR ordering</span><span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span></a>
            </article>

            <article data-component-id="card-elevated" data-component-type="card" data-component-variant="elevated" class="h-full p-gutter-xl rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col justify-between gap-gutter-lg">
              <div class="flex flex-col gap-gutter-md">
                <span class="w-11 h-11 rounded bg-light-surface-container-low border border-light-outline-variant text-light-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-title-lg" aria-hidden="true">skillet</span></span>
                <h3 class="font-title text-title-lg text-light-on-surface" data-design-text-token="title-lg">Kitchen, Inventory &amp; Menu</h3>
                <p class="font-body text-body-md text-light-on-surface-variant text-pretty" data-design-text-token="body-md">Manage menu categories and items, route orders to kitchen, and keep inventory visibility in one admin.</p>
              </div>
              <a href="{{ route('register') }}" class="font-label text-label-lg text-light-primary hover:underline inline-flex items-center gap-gutter-xs" data-design-text-token="label-lg"><span>Manage operations</span><span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span></a>
            </article>

            <article data-component-id="card-elevated" data-component-type="card" data-component-variant="elevated" class="h-full p-gutter-xl rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col justify-between gap-gutter-lg">
              <div class="flex flex-col gap-gutter-md">
                <span class="w-11 h-11 rounded bg-light-surface-container-low border border-light-outline-variant text-light-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-title-lg" aria-hidden="true">monitoring</span></span>
                <h3 class="font-title text-title-lg text-light-on-surface" data-design-text-token="title-lg">Reports, Staff &amp; Settings</h3>
                <p class="font-body text-body-md text-light-on-surface-variant text-pretty" data-design-text-token="body-md">Track reports, manage staff roles, and configure taxes, GSTIN, UPI, receipt, and WhatsApp settings.</p>
              </div>
              <a href="{{ route('pricing') }}" class="font-label text-label-lg text-light-primary hover:underline inline-flex items-center gap-gutter-xs" data-design-text-token="label-lg"><span>See plans</span><span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span></a>
            </article>
          </div>
        </div>
      </section>

      <!-- About Us Section (High-Contrast Black Band) -->
      <section id="about" class="py-16 lg:py-section bg-light-inverse-surface text-light-inverse-on-surface">
        <div class="max-w-7xl mx-auto px-gutter-lg lg:px-page-margin grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-center">
          <div class="lg:col-span-6">
            <img src="https://images.unsplash.com/photo-1552566626-52f8b828add9?auto=format&fit=crop&w=1200&q=80" alt="Restaurant team using Appixen POS" class="w-full aspect-[4/3] object-cover rounded-lg border border-dark-outline-variant">
          </div>
          <div class="lg:col-span-6 flex flex-col gap-gutter-lg">
            <span class="font-label text-label-sm text-dark-primary uppercase tracking-wider" data-design-text-token="label-sm">Why Appixen POS</span>
            <h2 class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-inverse-on-surface text-balance" data-design-text-token="headline-lg">Made for daily restaurant operations, not generic billing.</h2>
            <p class="font-body text-body-lg text-dark-on-surface-variant text-pretty" data-design-text-token="body-lg">Appixen POS covers the real workflow: menu setup, POS orders, kitchen tickets, inventory, QR table ordering, receipts, and reports - with role-based access for your team.</p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-lg pt-gutter-md border-t border-dark-outline-variant">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-mono text-mono-lg text-light-inverse-on-surface tabular-nums" data-design-text-token="mono-lg">Roles</span>
                <span class="font-body text-body-sm text-dark-on-surface-variant" data-design-text-token="body-sm">Owner, manager, cashier, waiter, kitchen</span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-mono text-mono-lg text-light-inverse-on-surface tabular-nums" data-design-text-token="mono-lg">GST</span>
                <span class="font-body text-body-sm text-dark-on-surface-variant" data-design-text-token="body-sm">Tax modes, GSTIN, UPI on receipts</span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-mono text-mono-lg text-light-inverse-on-surface tabular-nums" data-design-text-token="mono-lg">QR</span>
                <span class="font-body text-body-sm text-dark-on-surface-variant" data-design-text-token="body-sm">Table QR codes &amp; guest ordering</span>
              </div>
            </div>

            <div>
              <a href="{{ route('register') }}" class="inline-flex items-center gap-gutter-sm font-label text-label-lg text-dark-primary hover:underline" data-design-text-token="label-lg">
                <span>Create your account</span>
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
              </a>
            </div>
          </div>
        </div>
      </section>

      <!-- Pricing Section -->
      <section id="pricing" class="bg-light-surface-container-low py-section">
        <div class="max-w-[1440px] mx-auto px-gutter-lg">
          <div class="flex flex-col gap-gutter-xl">
            <div class="flex flex-col items-center text-center gap-gutter-xs max-w-[70ch] mx-auto">
              <span class="font-label text-label-lg text-light-primary">Simple, transparent pricing</span>
              <h2 class="font-headline text-headline-lg text-light-on-surface">One plan. All features. ₹255/month.</h2>
              <p class="font-body text-body-lg text-light-on-surface-variant">No platform fees, no hidden charges. Applicable government taxes, if any, are shown at checkout/invoice.</p>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-lg items-start">
              <article class="bg-light-surface-container-lowest rounded-md shadow-ambient p-8 flex flex-col gap-gutter-lg border border-light-primary">
                <div>
                  <span class="inline-block bg-light-primary text-light-on-primary rounded-full px-3 py-1 font-label text-label-sm mb-3">Single Restaurant Plan</span>
                  <h3 class="font-title text-title-lg text-light-on-surface">Appixen Single</h3>
                  <p class="font-body text-body-sm text-light-on-surface-variant mt-1">All implemented features included for one restaurant.</p>
                </div>
                <div class="flex items-baseline gap-1">
                  <span class="font-mono text-light-on-surface tabular-nums" style="font-size:2.5rem;line-height:1">₹255</span>
                  <span class="font-body text-body-sm text-light-on-surface-variant">/ month</span>
                </div>
                <ul class="flex flex-col gap-gutter-sm flex-1 text-sm">
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>POS billing, receipts & PDF receipts</li>
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>Menu, categories, orders & status flow</li>
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>Kitchen display & kitchen ticket flow</li>
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>Inventory, stock movements & low-stock tracking</li>
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>QR menu, table QR codes & guest ordering</li>
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>Reports & sales insights</li>
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>Staff users, roles & permissions</li>
                  <li class="flex gap-2"><span class="material-symbols-outlined text-light-primary" style="font-size:20px">check_circle</span>GST/tax mode, GSTIN, UPI, receipt & WhatsApp settings</li>
                </ul>
                <a href="{{ route('register') }}" class="inline-flex items-center justify-center bg-light-primary text-light-on-primary px-6 py-3 rounded-[2px] font-label text-label-lg w-full">Start 14-Day Trial</a>
              </article>
              <article class="bg-light-surface-container-lowest rounded-md shadow-ambient p-8 flex flex-col gap-gutter-md">
                <h3 class="font-title text-title-lg text-light-on-surface">Why ₹255 is better value</h3>
                <p class="font-body text-body-sm text-light-on-surface-variant">Typical market ranges for similar restaurant POS software; actual vendor pricing varies.</p>
                <div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr class="border-b"><th class="py-2 text-left">Area</th><th class="py-2 text-left text-light-primary">Appixen</th><th class="py-2 text-left">Typical higher-priced POS</th></tr></thead><tbody>
                  <tr class="border-b"><td class="py-2">Monthly price</td><td class="py-2 text-light-primary font-semibold">₹255/month</td><td class="py-2">₹999 - ₹3,000+/month</td></tr>
                  <tr class="border-b"><td class="py-2">Fees</td><td class="py-2 text-light-primary font-semibold">No platform/hidden fees</td><td class="py-2">Setup/add-on/support fees common</td></tr>
                  <tr class="border-b"><td class="py-2">Kitchen + inventory</td><td class="py-2 text-light-primary">Included</td><td class="py-2">Often higher plan/add-on</td></tr>
                  <tr class="border-b"><td class="py-2">QR menu + guest ordering</td><td class="py-2 text-light-primary">Included</td><td class="py-2">Often add-on</td></tr>
                  <tr class="border-b"><td class="py-2">Reports + staff roles</td><td class="py-2 text-light-primary">Included</td><td class="py-2">Often higher plan</td></tr>
                  <tr><td class="py-2">GST/UPI/receipt settings</td><td class="py-2 text-light-primary">Included</td><td class="py-2">Varies by vendor</td></tr>
                </tbody></table></div>
              </article>
            </div>
          </div>
        </div>
      </section>

    </main>

    <!-- Footer -->
    <footer class="bg-light-inverse-surface text-light-inverse-on-surface border-t border-dark-outline-variant py-12">
      <div class="max-w-7xl mx-auto px-gutter-lg lg:px-page-margin grid grid-cols-1 md:grid-cols-12 gap-gutter-xl">
        <div class="md:col-span-5 flex flex-col gap-gutter-md">
          <div class="flex items-center gap-gutter-sm">
            <span class="w-8 h-8 rounded bg-light-surface text-light-on-surface inline-flex items-center justify-center">
              <span class="material-symbols-outlined text-title-md" aria-hidden="true">point_of_sale</span>
            </span>
            <span class="font-headline text-title-lg" data-design-text-token="title-lg">Appixen POS</span>
          </div>
          <p class="font-body text-body-sm text-dark-on-surface-variant max-w-sm" data-design-text-token="body-sm">Restaurant POS for billing, kitchen, inventory, QR menu ordering, GST-ready receipts, and reports.</p>
        </div>

        <div class="md:col-span-2 flex flex-col gap-gutter-sm">
          <span class="font-label text-label-lg" data-design-text-token="label-lg">Product</span>
          <a href="#features" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Features</a>
          <a href="#workflows" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Workflows</a>
          <a href="{{ route('pricing') }}" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Pricing</a>
        </div>

        <div class="md:col-span-2 flex flex-col gap-gutter-sm">
          <span class="font-label text-label-lg" data-design-text-token="label-lg">Account</span>
          <a href="{{ route('login') }}" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Sign in</a>
          <a href="{{ route('register') }}" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Create account</a>
          <a href="{{ route('contact') }}" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Contact</a>
        </div>

        <div class="md:col-span-3 flex flex-col gap-gutter-sm">
          <span class="font-label text-label-lg" data-design-text-token="label-lg">Legal</span>
          <a href="{{ route('legal.privacy') }}" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Privacy</a>
          <a href="{{ route('legal.terms') }}" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Terms</a>
          <a href="{{ route('legal.compliance') }}" class="font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Compliance</a>
          <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-cookie-settings'))" class="text-left font-body text-body-sm text-dark-primary hover:underline" data-design-text-token="body-sm">Cookie settings</button>
          <span class="font-body text-body-sm text-dark-on-surface-variant pt-gutter-sm" data-design-text-token="body-sm">? {{ date('Y') }} Appixen POS</span>
        </div>
      </div>
    </footer>

  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var slides = document.querySelectorAll('#pos-carousel [data-slide]');
      var dots = document.querySelectorAll('#pos-carousel [data-slide-dot]');
      var prevBtn = document.getElementById('carousel-prev');
      var nextBtn = document.getElementById('carousel-next');
      var current = 0;

      function showSlide(index) {
        if (!slides.length) return;
        current = (index + slides.length) % slides.length;
        slides.forEach(function (slide, i) {
          var active = i === current;
          slide.hidden = !active;
          slide.style.display = active ? '' : 'none';
        });
        dots.forEach(function (dot, i) {
          var active = i === current;
          dot.setAttribute('aria-current', active ? 'true' : 'false');
          dot.className = active
            ? 'w-8 h-2.5 rounded-full bg-light-primary transition-colors duration-state-change'
            : 'w-2.5 h-2.5 rounded-full bg-light-outline-variant hover:bg-light-outline transition-colors duration-state-change';
        });
      }

      if (prevBtn) prevBtn.addEventListener('click', function () { showSlide(current - 1); });
      if (nextBtn) nextBtn.addEventListener('click', function () { showSlide(current + 1); });
      dots.forEach(function (dot, i) { dot.addEventListener('click', function () { showSlide(i); }); });
      showSlide(0);


    });
  </script>


  @include('components.cookie-banner')
</body></html>