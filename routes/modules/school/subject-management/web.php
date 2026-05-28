<?php

use App\Features\SubjectManagement;
use App\Modules\School\SubjectManagement\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(SubjectManagement::class)])
    ->prefix('subject-management')
    ->name('subject-management.')
    ->group(function () {

        // ── Subjects ───────────────────────────────────────────────────────────
        Route::resource('subjects', SubjectController::class);
    });
