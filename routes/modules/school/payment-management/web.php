<?php

use App\Features\PaymentManagement;
use App\Modules\School\PaymentManagement\Http\Controllers\PaymentController;
use App\Modules\School\PaymentManagement\Http\Controllers\SchoolBankAccountController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(PaymentManagement::class)])
    ->prefix('payment-management')
    ->name('payment-management.')
    ->group(function () {

        // ── Payments ───────────────────────────────────────────────────────────────
        Route::get('payments', [PaymentController::class, 'index'])
            ->name('payments.index');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])
            ->name('payments.show');
        Route::patch('payments/{payment}/confirm', [PaymentController::class, 'confirm'])
            ->name('payments.confirm');
        Route::patch('payments/{payment}/cancel', [PaymentController::class, 'cancel'])
            ->name('payments.cancel');

        // ── Bank Accounts ──────────────────────────────────────────────────────────
        Route::get('bank-accounts', [SchoolBankAccountController::class, 'index'])
            ->name('bank-accounts.index');
        Route::post('bank-accounts', [SchoolBankAccountController::class, 'store'])
            ->name('bank-accounts.store');
        Route::patch('bank-accounts/{bankAccount}/deactivate', [SchoolBankAccountController::class, 'deactivate'])
            ->name('bank-accounts.deactivate');
    });
