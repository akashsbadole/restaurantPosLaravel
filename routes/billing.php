<?php

use App\Http\Controllers\Billing\CheckoutController;
use App\Http\Controllers\Billing\PlanController;
use App\Http\Controllers\Billing\WebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'restaurant.member', 'branch'])->group(function () {
    Route::get('/billing/plans', [PlanController::class, 'index'])->name('billing.plans');
    Route::post('/billing/plan/{plan}', [PlanController::class, 'store'])->name('billing.choose');
    Route::post('/billing/checkout', [CheckoutController::class, 'store'])->name('billing.checkout');
    Route::get('/billing/checkout/fake/{reference}', [CheckoutController::class, 'fakePay'])->name('billing.fake-pay');
    Route::post('/billing/callback', [CheckoutController::class, 'callback'])->name('billing.callback');
    Route::get('/billing/result/{reference}', [CheckoutController::class, 'result'])->name('billing.result');
});

Route::post('/webhooks/{gateway}', WebhookController::class)
    ->name('billing.webhook');
