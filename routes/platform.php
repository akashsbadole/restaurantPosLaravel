<?php

use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\Platform\PlanController;
use App\Http\Controllers\Platform\RestaurantController;
use App\Http\Controllers\Platform\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'platform.admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/restaurants', [RestaurantController::class, 'index'])->name('restaurants.index');
    Route::post('/restaurants/{restaurant}/toggle-status', [RestaurantController::class, 'toggleStatus'])->name('restaurants.toggle');
    Route::post('/restaurants/{restaurant}/impersonate', [RestaurantController::class, 'impersonate'])->name('restaurants.impersonate');
    Route::post('/restaurants/{restaurant}/extend-trial', [RestaurantController::class, 'extendTrial'])->name('restaurants.extend-trial');

    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions/{subscription}/extend', [SubscriptionController::class, 'extend'])->name('subscriptions.extend');

    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
});
