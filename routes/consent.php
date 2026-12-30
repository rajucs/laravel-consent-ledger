<?php

use Illuminate\Support\Facades\Route;
use Rajucs\ConsentLedger\Http\AssetController;
use Rajucs\ConsentLedger\Http\ConsentController;

// "web" gives cookies and CSRF protection. Both routes share one rate limit.
Route::middleware(['web', 'throttle:consent-ledger'])->group(function () {
    Route::post('consent', [ConsentController::class, 'store'])->name('consent.store');
    Route::delete('consent', [ConsentController::class, 'destroy'])->name('consent.destroy');
});

// No ".js" or ".css" in these paths: some web servers would look for a file.
Route::get('consent/script', [AssetController::class, 'script'])->name('consent.script');
Route::get('consent/style', [AssetController::class, 'style'])->name('consent.style');

// Refreshes the CSRF cookie when a cached or long-open page has a stale one.
Route::middleware('web')->get('consent/token', [ConsentController::class, 'token'])->name('consent.token');
