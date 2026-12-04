<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestOrderController;
use App\Http\Controllers\Pages\PagesController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Pricing page
Route::get('/pricing', [PagesController::class, 'pricing'])->name('pricing');

// Contact page (standalone)
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

// Guest ordering from table QR codes
Route::get('/menu/{restaurant:slug}/{table}', [GuestOrderController::class, 'index'])->name('guest.order');
Route::post('/menu/{restaurant:slug}/{table}', [GuestOrderController::class, 'store'])->name('guest.order.store');
Route::get('/menu/{restaurant:slug}/{table}/confirmed/{order}', [GuestOrderController::class, 'confirmation'])->name('guest.order.confirmation');

// Enquiry form from welcome page (legacy)
Route::get('/enquiry', function () {
    return view('welcome');
})->name('enquiry');

require __DIR__.'/auth.php';
require __DIR__.'/billing.php';
require __DIR__.'/admin.php';
require __DIR__.'/platform.php';
