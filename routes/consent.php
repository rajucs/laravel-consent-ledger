<?php

use Illuminate\Support\Facades\Route;
use Rajucs\ConsentLedger\Http\ConsentController;

// "web" gives cookies and CSRF protection. Both routes share one rate limit.
Route::middleware(['web', 'throttle:consent-ledger'])->group(function () {
    Route::post('consent', [ConsentController::class, 'store'])->name('consent.store');
    Route::delete('consent', [ConsentController::class, 'destroy'])->name('consent.destroy');
});
