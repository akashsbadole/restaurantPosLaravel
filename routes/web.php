<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataRequestController;
use App\Http\Controllers\GuestOrderController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\OnlineOrderController;
use App\Http\Controllers\Pages\PagesController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'mr', 'hi'], true)) {
        session(['locale' => $locale]);
    }

    return back();
})->name('locale.switch');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/data-requests', [DataRequestController::class, 'store'])->name('profile.data-requests.store');
    Route::post('/profile/marketing-consent', [DataRequestController::class, 'marketing'])->name('profile.marketing-consent');
    Route::get('/profile/export', [DataRequestController::class, 'export'])->name('profile.export');
});

// Pricing page

// Legal & compliance
Route::prefix('legal')->name('legal.')->group(function () {
    Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
    Route::get('/terms', [LegalController::class, 'terms'])->name('terms');
    Route::get('/cookies', [LegalController::class, 'cookies'])->name('cookies');
    Route::get('/compliance', [LegalController::class, 'compliance'])->name('compliance');
    Route::get('/processors', [LegalController::class, 'processors'])->name('processors');
    Route::get('/security', [LegalController::class, 'security'])->name('security');
    Route::get('/ip', [LegalController::class, 'ip'])->name('ip');
});
Route::get('/pricing', [PagesController::class, 'pricing'])->name('pricing');

// Contact page (standalone)
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

// Guest ordering from table QR codes + first-party online ordering (guest-identified)
Route::middleware('guest')->group(function () {
    Route::get('/menu/{restaurant:slug}/{table}', [GuestOrderController::class, 'index'])->name('guest.order');
    Route::post('/menu/{restaurant:slug}/{table}', [GuestOrderController::class, 'store'])->name('guest.order.store');
    Route::get('/menu/{restaurant:slug}/{table}/confirmed/{order}', [GuestOrderController::class, 'confirmation'])->name('guest.order.confirmation');
    Route::get('/menu/{restaurant:slug}/{table}/status/{order}', [GuestOrderController::class, 'status'])->name('guest.order.status');

    Route::get('/order/{restaurant:slug}', [OnlineOrderController::class, 'index'])->name('online.order');
    Route::post('/order/{restaurant:slug}', [OnlineOrderController::class, 'store'])->name('online.order.store');
    Route::get('/order/{restaurant:slug}/track', [OnlineOrderController::class, 'track'])->name('online.track');
});

// Enquiry form from welcome page (legacy)
Route::get('/enquiry', function () {
    return view('welcome');
})->name('enquiry');

require __DIR__.'/auth.php';
require __DIR__.'/billing.php';
require __DIR__.'/admin.php';
require __DIR__.'/platform.php';
