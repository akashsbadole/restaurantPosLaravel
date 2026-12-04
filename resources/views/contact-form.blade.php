<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Contact - Appixen POS</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white dark:bg-[#0B1120] min-h-screen">

<!-- Skip link -->
<a href="#contact-main" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:bg-primary-600 focus:text-black focus:z-50">Skip to main content</a>

<!-- Contact Section -->
<section id="contact-main" class="py-24 md:py-32 max-w-2xl mx-auto px-6">

    <div class="bg-white dark:bg-neutral-950 rounded-2xl p-8 shadow-xl max-w-md mx-auto">

        <h2 class="text-2xl font-bold text-primary-900 dark:text-primary-100 mb-4">Send us a message</h2>

        <form action="{{ route('contact.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">Name</label>
                <input type="text" name="name" required class="w-full px-4 py-3 rounded-xl bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 focus:ring-2 focus:ring-primary-600 focus-transparent dark:bg-neutral-900 dark:border-neutral-700 placeholder='Your name' transition-all duration-300">
            </div>

            <div>
                <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">Email</label>
                <input type="email" name="email" required class="w-full px-4 py-3 rounded-xl bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 focus:ring-2 focus:ring-primary-600 focus-transparent dark:bg-neutral-900 dark:border-neutral-700 placeholder='name@example.com' transition-all duration-300">
            </div>

            <div>
                <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">Phone</label>
                <input type="tel" name="phone" class="w-full px-4 py-3 rounded-xl bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 focus:ring-2 focus:ring-primary-600 focus-transparent dark:bg-neutral-900 dark:border-neutral-700 placeholder='+91 98765 43210' transition-all duration-300">
            </div>

            <div>
                <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">Message</label>
                <textarea name="message" rows="4" class="w-full px-4 py-3 rounded-xl bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 focus:ring-2 focus:ring-primary-600 focus-transparent dark:bg-neutral-900 dark:border-neutral-700 resize transition-all duration-300 placeholder='Your message...'></textarea>
            </div>

            <button type="submit" class="w-full glass-btn glass-btn-primary py-3 rounded-full font-medium transition-colors hover:bg-primary-50 dark:hover:bg-primary-950">
                Send Message
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-neutral-500 dark:text-neutral-300">
            Got a question? We'll get back to you within 24 hours.
        </p>

    </div>

</section>

</body>
</html>