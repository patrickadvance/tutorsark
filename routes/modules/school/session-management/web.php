<?php

use App\Features\SessionManagement;
use App\Modules\School\SessionManagement\Http\Controllers\AcademicSessionController;
use App\Modules\School\SessionManagement\Http\Controllers\SessionSchoolClassFeeController;
use App\Modules\School\SessionManagement\Http\Controllers\TermController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(SessionManagement::class)])
    ->prefix('session-management')
    ->name('session-management.')
    ->group(function () {

        // ── Academic Sessions ──────────────────────────────────────────────────
        Route::resource('sessions', AcademicSessionController::class)
            ->except(['create', 'edit']);

        // ── Terms ────────────────────────────────────────────────────────────────
        Route::resource('sessions.terms', TermController::class)
            ->only(['store', 'update', 'destroy']);

        // ── Session → School Class → Term → Fee Structures ────────────────────
        Route::prefix('sessions/{session}/school-classes/{school_class}/terms/{term}')
            ->name('sessions.school-classes.terms.')
            ->group(function () {
                Route::get('fee-structures', [SessionSchoolClassFeeController::class, 'index'])
                    ->name('fee-structures.index');
                Route::post('fee-structures', [SessionSchoolClassFeeController::class, 'store'])
                    ->name('fee-structures.store');
            });
    });
