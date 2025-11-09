<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\MagicLinkController;


Route::middleware('guest')->group(function () {
    // Passwordless Authentication...
    Route::get('login/magic-link/{user:email}', [MagicLinkController::class, 'verify'])
        ->name('passwordless.login')->middleware('signed');
    Route::post('login/magic-link', [MagicLinkController::class, 'store'])
        ->name('passwordless.link')
        ->middleware('throttle:magic-link');
});
