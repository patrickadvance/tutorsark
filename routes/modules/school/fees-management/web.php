<?php

use App\Features\FeesManagement;
use App\Modules\School\FeesManagement\Http\Controllers\FeeInvoiceController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeManagementDashboardController;
use App\Modules\School\PaymentManagement\Http\Controllers\PaymentController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeRefundController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeStructureController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeTypeController;
use App\Modules\School\FeesManagement\Http\Controllers\SchoolBankAccountController;
use App\Modules\School\FeesManagement\Http\Controllers\StudentFeeController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(FeesManagement::class)])
    ->prefix('fees-management')
    ->name('fees-management.')
    ->group(function () {

        // ── Dashboard ──────────────────────────────────────────────────────────
        Route::get('dashboard', FeeManagementDashboardController::class)
            ->name('dashboard');

        // ── Fee Types ──────────────────────────────────────────────────────────
        Route::resource('fee-types', FeeTypeController::class, [
            'only' => ['index', 'store', 'update', 'destroy'],
        ]);

        // ── Fee Structures ─────────────────────────────────────────────────────
        Route::resource('fee-structures', FeeStructureController::class, [
            'only' => ['index'],
        ]);

        // ── Student Fees ───────────────────────────────────────────────────────
        Route::resource('student-fees', StudentFeeController::class, [
            'only' => ['index'],
        ]);
        Route::patch('student-fees/{studentFee}/discount', [StudentFeeController::class, 'applyDiscount'])
            ->name('student-fees.discount');
        Route::patch('student-fees/{studentFee}/waive', [StudentFeeController::class, 'waive'])
            ->name('student-fees.waive');
        // ── Fee Invoices ───────────────────────────────────────────────────────────
        Route::resource('fee-invoices', FeeInvoiceController::class, [
            'only' => ['index', 'show'],
        ]);

        // ── Fee Payments ──────────────────────────────────────────────────────────
        // Record payment (nested under invoice so we can reference the invoice)
        Route::post('fee-invoices/{feeInvoice}/payments', [PaymentController::class, 'store'])
            ->name('fee-invoices.payments.store');
        // Standalone payment routes
        Route::get('payments', [PaymentController::class, 'index'])
            ->name('payments.index');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])
            ->name('payments.show');
        Route::patch('payments/{payment}/confirm', [PaymentController::class, 'confirm'])
            ->name('payments.confirm');
        Route::patch('payments/{payment}/cancel', [PaymentController::class, 'cancel'])
            ->name('payments.cancel');

        // ── Fee Refunds (nested under invoice) ─────────────────────────────────────
        Route::post('fee-invoices/{feeInvoice}/refunds', [FeeRefundController::class, 'store'])
            ->name('fee-invoices.refunds.store');
        Route::patch('fee-invoices/{feeInvoice}/refunds/{feeRefund}/approve', [FeeRefundController::class, 'approve'])
            ->name('fee-invoices.refunds.approve');
        Route::patch('fee-invoices/{feeInvoice}/refunds/{feeRefund}/reject', [FeeRefundController::class, 'reject'])
            ->name('fee-invoices.refunds.reject');
        Route::patch('fee-invoices/{feeInvoice}/refunds/{feeRefund}/process', [FeeRefundController::class, 'process'])
            ->name('fee-invoices.refunds.process');

        // ── School Bank Accounts ───────────────────────────────────────────────────
        Route::get('bank-accounts', [SchoolBankAccountController::class, 'index'])
            ->name('bank-accounts.index');
        Route::post('bank-accounts', [SchoolBankAccountController::class, 'store'])
            ->name('bank-accounts.store');
        Route::patch('bank-accounts/{bankAccount}/deactivate', [SchoolBankAccountController::class, 'deactivate'])
            ->name('bank-accounts.deactivate');
    });
