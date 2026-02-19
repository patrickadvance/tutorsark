<?php

use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\Passport\AuthorizationController;
use App\Http\Controllers\Auth\Socialite\ProviderCallbackController;
use App\Http\Controllers\Auth\Socialite\ProviderRedirectController;
use App\Http\Controllers\Auth\SsoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    // Passwordless Authentication...
    Route::get('login/magic-link/{user:email}', [MagicLinkController::class, 'verify'])
        ->name('passwordless.login')->middleware('signed:relative');
    Route::post('login/magic-link', [MagicLinkController::class, 'store'])
        ->name('passwordless.link')
        ->middleware('throttle:magic-link');

    // SSO Authentication...
    Route::get('login/sso', [SsoController::class, '__invoke'])->name('sso.login');

    // Social Authentication...
    Route::get('login/{provider}', [ProviderRedirectController::class, '__invoke'])->name('social.login');
    Route::get('login/{provider}/callback', [ProviderCallbackController::class, '__invoke']);
});

// Authorization routes for OAuth
Route::get('/auth/redirect', [AuthorizationController::class, 'redirect']);
Route::get('/auth/callback', [AuthorizationController::class, 'callback']);
