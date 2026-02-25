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
        Route::resource('sessions', AcademicSessionController::class);
        Route::patch('sessions/{session}/set-current', [AcademicSessionController::class, 'setCurrent'])
            ->name('sessions.set-current');

        // ── Terms (managed via dialog on session Show page) ────────────────────
        Route::resource('terms', TermController::class)->only(['store', 'update', 'destroy']);
        Route::patch('terms/{term}/set-current', [TermController::class, 'setCurrent'])
            ->name('terms.set-current');
    });
