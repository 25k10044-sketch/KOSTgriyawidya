<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\WardenController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
Route::get('/auth/google', [AuthController::class, 'googleRedirect'])->name('google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->name('google.callback');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/payment-proofs/{proof}', [ResidentController::class, 'showProof'])->name('proof.show');
    Route::get('/owner/payments', [OwnerController::class, 'payments'])->middleware('role:owner')->name('owner.payments');
    Route::patch('/owner/payment-proofs/{proof}', [OwnerController::class, 'reviewPayment'])->middleware('role:owner')->name('owner.payments.review');
    Route::middleware('role:owner,warden')->prefix('warden')->name('warden.')->group(function () {
        Route::post('/property-photos', [WardenController::class, 'storePhotos'])->middleware('role:warden')->name('property-photos.store');
        Route::delete('/property-photos/{propertyPhoto}', [WardenController::class, 'destroyPhoto'])->middleware('role:warden')->name('property-photos.destroy');
        Route::get('/residents', [WardenController::class, 'residents'])->middleware('role:warden')->name('residents');
        Route::patch('/residents/{resident}/approve', [WardenController::class, 'approveRegistration'])->middleware('role:warden')->name('residents.approve');
        Route::patch('/residents/{resident}/status', [WardenController::class, 'updateResidentStatus'])->middleware('role:warden')->name('residents.status');
        Route::delete('/residents/{resident}', [WardenController::class, 'destroyResident'])->middleware('role:warden')->name('residents.destroy');
        Route::patch('/residents/{resident}', [WardenController::class, 'updateResident'])->middleware('role:warden')->name('residents.update');
        Route::post('/residents', [WardenController::class, 'storeResident'])->middleware('role:warden')->name('residents.store');
        Route::post('/rooms', [WardenController::class, 'storeRoom'])->middleware('role:warden')->name('rooms.store');
        Route::patch('/rooms/{room}', [WardenController::class, 'updateRoom'])->middleware('role:warden')->name('rooms.update');
        Route::patch('/rooms/{room}/photo', [WardenController::class, 'updateRoomPhoto'])->middleware('role:warden')->name('rooms.photo.update');
        Route::delete('/rooms/{room}', [WardenController::class, 'destroyRoom'])->middleware('role:warden')->name('rooms.destroy');
        Route::get('/bills', [WardenController::class, 'bills'])->middleware('role:warden')->name('bills');
        Route::post('/bills/generate', [WardenController::class, 'generateBills'])->middleware('role:warden')->name('bills.generate');
        Route::patch('/bills/{bill}/status', [WardenController::class, 'updateBillStatus'])->middleware('role:warden')->name('bills.status');
        Route::get('/payment-archive', [OwnerController::class, 'payments'])->middleware('role:warden')->name('payment-archive');
        Route::patch('/payment-proofs/{proof}', [WardenController::class, 'reviewPayment'])->middleware('role:warden')->name('payments.review');
        Route::get('/reminders/{tenant}', [WardenController::class, 'reminder'])->middleware('role:warden')->name('reminders');
    });

    Route::get('/my-bills', [ResidentController::class, 'bills'])->middleware('role:tenant')->name('resident.bills');
    Route::post('/my-bills/{bill}/proof', [ResidentController::class, 'uploadProof'])->middleware('role:tenant')->name('resident.proofs.store');
});
