<?php

use App\Features\ClassManagement;
use App\Modules\School\ClassManagement\Http\Controllers\ClassArmController;
use App\Modules\School\ClassManagement\Http\Controllers\ClassRoomController;
use App\Modules\School\ClassManagement\Http\Controllers\DivisionController;
use App\Modules\School\ClassManagement\Http\Controllers\SchoolClassController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(ClassManagement::class)])
    ->prefix('class-management')
    ->name('class-management.')
    ->group(function () {

        // ── Divisions ──────────────────────────────────────────────────────────
        Route::resource('divisions', DivisionController::class);

        // ── School Classes ─────────────────────────────────────────────────────
        Route::resource('school-classes', SchoolClassController::class);

        // ── Class Arms ──────────────────────────────────────────────────
        Route::resource('class-arms', ClassArmController::class)
            ->only(['show', 'store', 'update', 'destroy']);

        // ── Class Rooms ────────────────────────────────────────────────────────
        Route::resource('class-rooms', ClassRoomController::class);
    });
