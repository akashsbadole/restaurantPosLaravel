<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Active payment gateway
    |--------------------------------------------------------------------------
    | Supported: razorpay, paytm, fake (local development / tests)
    */

    'gateway' => env('BILLING_GATEWAY', 'razorpay'),

    /*
    |--------------------------------------------------------------------------
    | Trial length in days for new restaurants
    */

    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Single-store mode: no plan limits enforced at all
    */

    'single_store' => (bool) env('BILLING_SINGLE_STORE', false),

    /*
    |--------------------------------------------------------------------------
    | Gateway credentials are read from config('services.*')
    */

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'paytm' => [
        'environment' => env('PAYTM_ENVIRONMENT', 'staging'),
        'merchant_id' => env('PAYTM_MERCHANT_ID'),
        'merchant_key' => env('PAYTM_MERCHANT_KEY'),
        'website' => env('PAYTM_WEBSITE', 'WEBSTAGING'),
        'webhook_secret' => env('PAYTM_WEBHOOK_SECRET'),
    ],
];
