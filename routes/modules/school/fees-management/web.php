<?php

use App\Features\FeesManagement;
use App\Modules\School\FeesManagement\Http\Controllers\FeeInvoiceController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeManagementDashboardController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeRefundController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeStructureController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeTypeController;
use App\Modules\School\FeesManagement\Http\Controllers\StudentFeeController;
use App\Modules\School\PaymentManagement\Http\Controllers\PaymentController;
use App\Modules\School\FeesManagement\Http\Controllers\SessionSchoolClassFeeController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

    
Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(FeesManagement::class)])
    ->prefix('fees-management')
    ->name('fees-management.')
    ->group(function () {
            // ── Session → School Class → Term → Fee Structures ────────────────────
            Route::prefix('terms/{term}/school-classes/{school_class}')
                ->name('sessions.school-classes.terms.')
                ->group(function () {
                    Route::resource('fee-structures', SessionSchoolClassFeeController::class, [
                        'only' => ['index', 'store'],
                    ]);
                });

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

            // ── Fee Invoices ───────────────────────────────────────────────────────
            Route::resource('fee-invoices', FeeInvoiceController::class, [
                'only' => ['index', 'show'],
            ]);

            // ── Fee Payments (store only — nested under invoice) ───────────────────
            Route::post('fee-invoices/{feeInvoice}/payments', [PaymentController::class, 'store'])
                ->name('fee-invoices.payments.store');

            // ── Fee Refunds (nested under invoice) ─────────────────────────────────
            Route::post('fee-invoices/{feeInvoice}/refunds', [FeeRefundController::class, 'store'])
                ->name('fee-invoices.refunds.store');
            Route::patch('fee-invoices/{feeInvoice}/refunds/{feeRefund}/approve', [FeeRefundController::class, 'approve'])
                ->name('fee-invoices.refunds.approve');
            Route::patch('fee-invoices/{feeInvoice}/refunds/{feeRefund}/reject', [FeeRefundController::class, 'reject'])
                ->name('fee-invoices.refunds.reject');
            Route::patch('fee-invoices/{feeInvoice}/refunds/{feeRefund}/process', [FeeRefundController::class, 'process'])
                ->name('fee-invoices.refunds.process');
        });