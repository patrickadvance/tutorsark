<?php

use App\Features\SubjectManagement;
use App\Modules\School\SubjectManagement\Http\Controllers\SubjectController;
use App\Modules\School\SubjectManagement\Http\Controllers\TextbookAllocationController;
use App\Modules\School\SubjectManagement\Http\Controllers\TextbookController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(SubjectManagement::class)])
    ->prefix('subject-management')
    ->name('subject-management.')
    ->group(function () {

        // ── Subjects ───────────────────────────────────────────────────────────
        Route::resource('subjects', SubjectController::class);

        // ── Textbooks ──────────────────────────────────────────────────────────
        Route::resource('textbooks', TextbookController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);

        // ── Textbook ↔ Allocation attachment ──────────────────────────────────
        Route::post('textbooks/{textbook}/allocations', [TextbookAllocationController::class, 'store'])
            ->name('textbooks.allocations.store');

        Route::delete('textbooks/{textbook}/allocations/{allocation}', [TextbookAllocationController::class, 'destroy'])
            ->name('textbooks.allocations.destroy');
    });
