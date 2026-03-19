<?php

use App\Features\SessionManagement;
use App\Modules\School\SessionManagement\Http\Controllers\AcademicClassController;
use App\Modules\School\SessionManagement\Http\Controllers\AcademicSessionController;
use App\Modules\School\SessionManagement\Http\Controllers\TermController;
use App\Modules\School\SessionManagement\Http\Controllers\SubjectAllocationController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(SessionManagement::class)])
    ->prefix('session-management')
    ->name('session-management.')
    ->group(function () {

        // ── Academic Sessions ──────────────────────────────────────────────────
        Route::resource('sessions', AcademicSessionController::class);

        // ── Terms ────────────────────────────────────────────────────────────────
        Route::resource('sessions.terms', TermController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // ── Academic Classes ──────────────────────────────────────────────────────
        Route::resource('sessions.academic-classes', AcademicClassController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy']);

        // ── Academic Class Subjects ───────────────────────────────────────────
        Route::resource('academic-classes.subjects', SubjectAllocationController::class)
            ->only(['store', 'update', 'destroy']);
    });
