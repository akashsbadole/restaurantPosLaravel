<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Pricing - Appixen POS</title>

    @scripts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white dark:bg-[#0B1120] min-h-screen">

<!-- Skip link -->
<a href="#pricing-main" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:bg-primary-600 focus:text-black focus:z-50">Skip to main content</a>

<main id="pricing-main" class="pt-24">

<!-- Pricing Header -->
<section class="mb-16 pb-8 border-b border-neutral-200 dark:border-neutral-700">
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-8">
            <div>
                <p class="text-primary-600 text-sm font-medium uppercase tracking-wider mb-2">Pricing</p>
                <h1 class="text-4xl font-bold text-primary-900 dark:text-primary-100">Simple, transparent pricing</h1>
            </div>
            <div class="text-right">
                <p class="text-neutral-500 text-sm mb-4">All plans include:</p>
                <ul class="flex flex-col md:flex-row gap-2 text-xs md:text-sm md:space-x-2">
                    <li class="flex items-center gap-1 px-3 py-1 rounded bg-primary-50 dark:bg-primary-950 text-primary-600">
                        <svg class="w-3 h-3 fill-current" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/></svg>
                        Unlimited menu items
                    </li>
                    <li class="flex items-center gap-1 px-3 py-1 rounded bg-primary-50 dark:bg-primary-950 text-primary-600">
                        <svg class="w-3 h-3 fill-current" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/></svg>
                        Role-based access
                    </li>
                    <li class="flex items-center gap-1 px-3 py-1 rounded bg-primary-50 dark:bg-primary-950 text-primary-600">
                        <svg class="w-3 h-3 fill-current" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.57l5.86-1.02L22 9.27l-5.03-4.89L12 2z"/></svg>
                        Daily backups
                    </li>
                </ul>
            </div>
        </div>

        <!-- Currency Selector -->
        <div class="mb-8">
            <label class="text-neutral-600 dark:text-neutral-300 text-sm mb-2 block">Currency</label>
            <select id="currency-selector" class="rounded-lg bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 px-4 py-2 focus:ring-2 focus:ring-primary-600 focus-transparent dark:bg-neutral-900 dark:border-neutral-700 transition-colors">
                <option value="INR" {{ request('currency') == 'INR' ? 'selected' : '' }}>INR (India)</option>
                <option value="USD" {{ request('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                <option value="EUR" {{ request('currency') == 'EUR' ? 'selected' : '' }}>EUR</option>
                <option value="GBP" {{ request('currency') == 'GBP' ? 'selected' : '' }}>GBP</option>
                <option value="AED" {{ request('currency') == 'AED' ? 'selected' : '' }}>AED</option>
                <option value="SAR" {{ request('currency') == 'SAR' ? 'selected' : '' }}>SAR</option>
                <option value="JPY" {{ request('currency') == 'JPY' ? 'selected' : '' }}>JPY</option>
            </select>
        </div>
    </div>
</section>

<!-- Comparison Table -->
<section id="pricing-main" class="py-24 md:py-32">
    <div class="max-w-6xl mx-auto px-6">

        <div class="bg-white dark:bg-neutral-950 rounded-2xl p-8 border border-neutral-200 dark:border-neutral-800">

            <!-- Table Header -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="font-medium text-primary-900 dark:text-primary-100 text-left">Feature</div>
                <div class="font-medium text-primary-900 dark:text-primary-100 text-center">Free</div>
                <div class="font-medium text-primary-900 dark:text-primary-100 text-center">Pro</div>
                <div class="font-medium text-primary-900 dark:text-primary-100 text-center">Business</div>
            </div>

            <!-- Table Body -->
            <div class="divide-y divide-neutral-200 dark:divide-neutral-800">

                <!-- Branches -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Branches</div>
                    <div class="text-center">1 branch</div>
                    <div class="text-center">Unlimited</div>
                    <div class="text-center">5 included (₹399 extra)</div>
                </div>

                <!-- Menu Items -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Menu items</div>
                    <div class="text-center">30 items</div>
                    <div class="text-center">Unlimited</div>
                    <div class="text-center">Unlimited</div>
                </div>

                <!-- Users -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Users</div>
                    <div class="text-center">1 user</div>
                    <div class="text-center">5 users</div>
                    <div class="text-center">Unlimited</div>
                </div>

                <!-- Kitchen Display -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Kitchen display</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Included</div>
                    <div class="text-center">Included</div>
                </div>

                <!-- Inventory -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Inventory</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Included</div>
                    <div class="text-center">Included</div>
                </div>

                <!-- Reports -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Reports</div>
                    <div class="text-center">Basic</div>
                    <div class="text-center">All reports</div>
                    <div class="text-center">All reports</div>
                </div>

                <!-- Support -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Support</div>
                    <div class="text-center">Community</div>
                    <div class="text-center">Email support</div>
                    <div class="text-center">Priority support</div>
                </div>

                <!-- WhatsApp Orders -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">WhatsApp orders</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Included</div>
                    <div class="text-center">Included</div>
                </div>

                <!-- CSV Export -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">CSV export</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Included</div>
                    <div class="text-center">Included</div>
                </div>

                <!-- AI Analyst -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">AI analyst</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Included</div>
                </div>

                <!-- Onboarding Call -->
                <div class="grid grid-cols-4 py-3">
                    <div class="font-medium text-neutral-700 dark:text-neutral-300 text-left">Onboarding call</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Not included</div>
                    <div class="text-center">Included</div>
                </div>

            </div>

            <!-- Pricing Footers -->
            <div class="grid grid-cols-4 gap-6 mt-8 pt-8 border-t border-neutral-200 dark:border-neutral-800">

                <!-- Free Plan Footer -->
                <div>
                    <p class="text-primary-600 font-medium text-sm">Free</p>
                    <p class="text-neutral-500 text-sm">₹0 / month</p>
                    <a href="{{ route('contact.store') }}" class="text-primary-600 text-sm font-medium mt-2 underline">Start 14-day trial</a>
                </div>

                <!-- Pro Plan Footer -->
                <div>
                    <p class="text-primary-600 font-medium text-sm">Pro</p>
                    <p class="text-neutral-500 text-sm">₹1,499 / month</p>
                    <p class="text-neutral-500 text-sm line-through">₹1,999 / month</p>
                    <a href="{{ route('contact.store') }}" class="text-primary-600 text-sm font-medium mt-2 underline">Start 14-day trial</a>
                </div>

                <!-- Business Plan Footer -->
                <div>
                    <p class="text-primary-600 font-medium text-sm">Business</p>
                    <p class="text-neutral-500 text-sm">₹3,999 / month</p>
                    <p class="text-neutral-500 text-sm line-through">₹4,999 / month</p>
                    <a href="{{ route('contact.store') }}" class="text-primary-600 text-sm font-medium mt-2 underline">Start 14-day trial</a>
                </div>

            </div>

        </div>

        <!-- Monthly/Annual Toggle -->
        <div class="mt-12 text-center">
            <p class="text-neutral-600 dark:text-neutral-300 text-sm mb-4">Billing cycle</p>
            <div class="inline-flex gap-4">
                <button id="monthly-toggle" class="px-4 py-2 rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-950 dark:text-primary-100 font-medium transition-colors hover:bg-primary-100 dark:hover:bg-primary-800" data-plan="monthly">
                    Monthly
                </button>
                <button id="annual-toggle" class="px-4 py-2 rounded-lg bg-primary-100 text-primary-800 dark:bg-primary-950 dark:text-primary-100 font-medium transition-colors hover:bg-primary-200 dark:hover:bg-primary-800" data-plan="annual">
                    Annual <span class="text-xs font-medium">2 months free</span>
                </button>
            </div>
        </div>

    </div>
</section>

<!-- CTA at bottom -->
<section class="py-16 bg-primary-50 dark:bg-primary-900">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-md mx-auto text-center">
            <h2 class="text-2xl md:text-3xl font-bold text-black dark:text-primary-900 mb-4">Start your free trial today</h2>
            <p class="text-primary-100 dark:text-primary-200 text-lg mb-6 max-w-2xl mx-auto">
                14-day free trial, no card needed. Join thousands of restaurant owners.
            </p>
            <a href="{{ route('contact.store') }}" class="glass-btn glass-btn-primary text-lg font-medium px-8 py-3 rounded-full transition-colors hover:bg-primary-500 dark:hover:bg-primary-400">
                Get started
            </a>
        </div>
    </div>
</section>

</main>

<script>
    // Monthly/Annual toggle
    document.addEventListener('DOMContentLoaded', function() {
        const monthlyToggle = document.getElementById('monthly-toggle');
        const annualToggle = document.getElementById('annual-toggle');

        if (monthlyToggle && annualToggle) {
            monthlyToggle.addEventListener('click', function() {
                monthlyToggle.classList.add('bg-primary-50', 'text-primary-600', 'dark:bg-primary-950', 'dark:text-primary-100');
                monthlyToggle.classList.remove('bg-primary-100', 'text-primary-800', 'dark:bg-primary-950', 'dark:text-primary-100');
                annualToggle.classList.remove('bg-primary-100', 'text-primary-800', 'dark:bg-primary-950', 'dark:text-primary-100');
                annualToggle.classList.add('bg-primary-50', 'text-primary-600', 'dark:bg-primary-950', 'dark:text-primary-100');
            });

            annualToggle.addEventListener('click', function() {
                annualToggle.classList.add('bg-primary-100', 'text-primary-800', 'dark:bg-primary-950', 'dark:text-primary-100');
                annualToggle.classList.remove('bg-primary-50', 'text-primary-600', 'dark:bg-primary-950', 'dark:text-primary-100');
                monthlyToggle.classList.remove('bg-primary-50', 'text-primary-600', 'dark:bg-primary-950', 'dark:text-primary-100');
                monthlyToggle.classList.add('bg-primary-100', 'text-primary-800', 'dark:bg-primary-950', 'dark:text-primary-100');
            });
        }
    });

    // Currency selector
    document.addEventListener('DOMContentLoaded', function() {
        const currencySelector = document.getElementById('currency-selector');
        if (currencySelector) {
            currencySelector.addEventListener('change', function() {
                const currency = this.value;
                // Redirect to same page with new currency
                const url = new URL(window.location.href);
                url.searchParams.set('currency', currency);
                window.location.href = url.toString();
            });
        }
    });
</script>

</body>
</html>