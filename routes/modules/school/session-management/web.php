<?php

use App\Features\SessionManagement;
use App\Modules\School\SessionManagement\Http\Controllers\AcademicSessionController;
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

        Route::resource('terms', TermController::class)
            ->only(['index', 'show']);

    });
