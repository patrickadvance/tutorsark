<?php

use App\Features\FeesManagement;
use App\Modules\School\FeesManagement\Http\Controllers\FeeStructureController;
use App\Modules\School\FeesManagement\Http\Controllers\FeeTypeController;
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


            // ── Fee Types ──────────────────────────────────────────────────────────
            Route::resource('fee-types', FeeTypeController::class, [
                'only' => ['index', 'store', 'update', 'destroy'],
            ]);

            // ── Fee Structures ─────────────────────────────────────────────────────
            Route::resource('fee-structures', FeeStructureController::class, [
                'only' => ['index'],
            ]);
        });
