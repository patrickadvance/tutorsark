<?php

use App\Features\FinanceManagement;
use App\Modules\School\FinanceManagement\Http\Controllers\FeeStructureController;
use App\Modules\School\FinanceManagement\Http\Controllers\FeeTypeController;
use App\Modules\School\FinanceManagement\Http\Controllers\FinanceManagementDashboardController;
use App\Modules\School\FinanceManagement\Http\Controllers\InvoiceController;
use App\Modules\School\FinanceManagement\Http\Controllers\InvoiceItemController;
use App\Modules\School\FinanceManagement\Http\Controllers\InvoiceRefundController;
use App\Modules\School\FinanceManagement\Http\Controllers\PaymentController;
use App\Modules\School\FinanceManagement\Http\Controllers\SchoolBankAccountController;
use App\Modules\School\FinanceManagement\Http\Controllers\SessionSchoolClassFeeController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(FinanceManagement::class)])
    ->prefix('finance-management')
    ->name('finance-management.')
    ->group(function () {

        // ── Dashboard ──────────────────────────────────────────────────────────────
        Route::get('dashboard', FinanceManagementDashboardController::class)
            ->name('dashboard');

        // ── Invoices ───────────────────────────────────────────────────────────────
        Route::get('invoices', [InvoiceController::class, 'index'])
            ->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])
            ->name('invoices.show');
        Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])
            ->name('invoices.payments.store');

        // ── Invoice Items (discount / waive) ───────────────────────────────────────
        Route::patch('invoices/{invoice}/items/{invoiceItem}/discount', [InvoiceItemController::class, 'discount'])
            ->name('invoices.items.discount');
        Route::patch('invoices/{invoice}/items/{invoiceItem}/waive', [InvoiceItemController::class, 'waive'])
            ->name('invoices.items.waive');

        // ── Refunds (nested under invoices) ────────────────────────────────────────
        Route::post('invoices/{invoice}/refunds', [InvoiceRefundController::class, 'store'])
            ->name('invoices.refunds.store');
        Route::patch('invoices/{invoice}/refunds/{invoiceRefund}/approve', [InvoiceRefundController::class, 'approve'])
            ->name('invoices.refunds.approve');
        Route::patch('invoices/{invoice}/refunds/{invoiceRefund}/reject', [InvoiceRefundController::class, 'reject'])
            ->name('invoices.refunds.reject');
        Route::patch('invoices/{invoice}/refunds/{invoiceRefund}/process', [InvoiceRefundController::class, 'process'])
            ->name('invoices.refunds.process');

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

        // ── Fees (fee types and fee structures) ───────────────────────────────────
        // ── Session → School Class → Term → Fee Structures ────────────────────
        Route::prefix('terms/{term}/school-classes/{school_class}')
            ->name('sessions.school-classes.terms.')
            ->group(function () {
                Route::resource('fee-structures', SessionSchoolClassFeeController::class, [
                    'only' => ['index', 'store'],
                ]);
            });

        // ── Fee Types ──────────────────────────────────────────────────────────
        Route::resource('fee-types', FeeTypeController::class, [
            'only' => ['index', 'store', 'update', 'destroy'],
        ]);

        // ── Fee Structures ─────────────────────────────────────────────────────
        Route::resource('fee-structures', FeeStructureController::class, [
            'only' => ['index'],
        ]);
    });
