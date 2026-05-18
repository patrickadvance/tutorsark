<?php

use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\Passport\AuthorizationController;
use App\Http\Controllers\Auth\Socialite\ProviderCallbackController;
use App\Http\Controllers\Auth\Socialite\ProviderRedirectController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\Settings\ProfileController;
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

// Profile completion — registered on both central and school domain via this shared file.
// On the school domain the 'school.' prefix is applied automatically, giving
// route names school.profile.complete / school.profile.complete.store.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('profile/complete', [ProfileController::class, 'complete'])->name('profile.complete');
    Route::post('profile/complete', [ProfileController::class, 'completeStore'])->name('profile.complete.store');
});
