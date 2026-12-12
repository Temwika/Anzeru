<?php

use Illuminate\Support\Facades\Route;

Route::get('/', [App\Http\Controllers\LandingController::class, 'index'])->name('home');
Route::get('/quote', [App\Http\Controllers\LandingController::class, 'quote'])->middleware('throttle:60,1')->name('quote');

Route::middleware(['auth'])->group(function () {
    Route::get('/receipts/{id}', [App\Http\Controllers\ReceiptController::class, 'show'])
        ->name('receipts.show');
});

Route::middleware(['auth', App\Http\Middleware\SetTenant::class])->group(function () {
    Route::get('/agreements/{loan}', [App\Http\Controllers\LoanAgreementController::class, 'show'])
        ->name('agreements.show');
    Route::get('/agreements/{loan}/whatsapp', [App\Http\Controllers\LoanAgreementController::class, 'whatsapp'])
        ->name('agreements.whatsapp');
});

// The copy a borrower or guarantor opens from WhatsApp: no sign-in, but the link is signed and expires.
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/a/{loan}', [App\Http\Controllers\LoanAgreementController::class, 'shared'])
        ->name('agreements.shared');
});
