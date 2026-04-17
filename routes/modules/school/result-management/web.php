<?php

use App\Features\ResultManagement;
use App\Modules\School\ResultManagement\Http\Controllers\GradingScaleController;
use App\Modules\School\ResultManagement\Http\Controllers\GradingSystemController;
use App\Modules\School\ResultManagement\Http\Controllers\StudentTraitController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(ResultManagement::class)])
    ->prefix('result-management')
    ->name('result-management.')
    ->group(function () {

        // ── Grading Systems ──────────────────────────────────────────────────
        Route::resource('grading-systems', GradingSystemController::class);

        // ── Grading Scales (nested under grading system) ─────────────────────
        Route::post(
            'grading-systems/{grading_system}/scales',
            [GradingScaleController::class, 'store']
        )->name('grading-systems.scales.store');

        Route::put(
            'grading-systems/{grading_system}/scales/{grading_scale}',
            [GradingScaleController::class, 'update']
        )->name('grading-systems.scales.update');

        Route::delete(
            'grading-systems/{grading_system}/scales/{grading_scale}',
            [GradingScaleController::class, 'destroy']
        )->name('grading-systems.scales.destroy');

        // ── Student Traits (Affective / Cognitive / Psychomotor) ──────────────
        Route::resource('student-traits', StudentTraitController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });
