<?php

use App\Http\Controllers\Settings\AddressController;
use App\Http\Controllers\Settings\BankAccountController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use App\Http\Controllers\Settings\AuthorizedClientController;
use App\Http\Controllers\Settings\DeveloperAccessController;
use App\Http\Controllers\Settings\OauthClientController;
use App\Http\Controllers\Settings\PersonalAccessTokenController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('user-password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance.edit');

    Route::get('settings/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    Route::get('settings/account', function () {
        return Inertia::render('settings/DeleteAccount');
    })->name('account.show');

    // Addresses
    Route::get('settings/addresses', [AddressController::class, 'index'])->name('settings.addresses.index');
    Route::post('settings/addresses', [AddressController::class, 'store'])->name('settings.addresses.store');
    Route::patch('settings/addresses/{address}', [AddressController::class, 'update'])->name('settings.addresses.update');
    Route::delete('settings/addresses/{address}', [AddressController::class, 'destroy'])->name('settings.addresses.destroy');
    Route::patch('settings/addresses/{address}/primary', [AddressController::class, 'setPrimary'])->name('settings.addresses.set-primary');
    Route::patch('settings/addresses/{address}/location', [AddressController::class, 'setLocation'])->name('settings.addresses.set-location');

    // Bank accounts
    Route::get('settings/bank-accounts', [BankAccountController::class, 'index'])->name('settings.bank-accounts.index');
    Route::post('settings/bank-accounts', [BankAccountController::class, 'store'])->name('settings.bank-accounts.store');
    Route::patch('settings/bank-accounts/{bankAccount}/deactivate', [BankAccountController::class, 'deactivate'])->name('settings.bank-accounts.deactivate');

    // Developer Access
    Route::get('settings/developer', [DeveloperAccessController::class, 'index'])->name('settings.developer.index');
    Route::post('settings/developer/apply', [DeveloperAccessController::class, 'apply'])->name('settings.developer.apply');

    Route::middleware('developer-access')->prefix('settings/developer')->name('settings.developer.')->group(function () {
        // OAuth Clients
        Route::name('oauth-clients.')->group(function () {
            Route::get('oauth-clients', [OauthClientController::class, 'index'])->name('index');
            Route::post('oauth-clients', [OauthClientController::class, 'store'])->name('store');
            Route::get('oauth-clients/{client}', [OauthClientController::class, 'show'])->name('show');
            Route::put('oauth-clients/{client}', [OauthClientController::class, 'update'])->name('update');
            Route::delete('oauth-clients/{client}', [OauthClientController::class, 'destroy'])->name('destroy');
            Route::post('oauth-clients/{client}/regenerate-secret', [OauthClientController::class, 'regenerateSecret'])->name('regenerate-secret');
        });

        // Personal Access Tokens
        Route::name('personal-access-tokens.')->group(function () {
            Route::get('personal-access-tokens', [PersonalAccessTokenController::class, 'index'])->name('index');
            Route::post('personal-access-tokens', [PersonalAccessTokenController::class, 'store'])->name('store');
            Route::delete('personal-access-tokens/{token}', [PersonalAccessTokenController::class, 'destroy'])->name('destroy');
        });

        // Authorized Client Applications
        Route::name('authorized-clients.')->group(function () {
            Route::get('authorized-clients', [AuthorizedClientController::class, 'index'])->name('index');
            Route::delete('authorized-clients/{clientId}', [AuthorizedClientController::class, 'destroy'])->name('destroy');
        });
    });
});
