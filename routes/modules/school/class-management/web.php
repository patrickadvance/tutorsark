<?php

use App\Features\ClassManagement;
use App\Modules\School\ClassManagement\Http\Controllers\AcademicClassController;
use App\Modules\School\ClassManagement\Http\Controllers\AcademicClassStudentsController;
use App\Modules\School\ClassManagement\Http\Controllers\ClassArmController;
use App\Modules\School\ClassManagement\Http\Controllers\ClassRoomController;
use App\Modules\School\ClassManagement\Http\Controllers\DivisionController;
use App\Modules\School\ClassManagement\Http\Controllers\SchoolClassController;
use App\Modules\School\ClassManagement\Http\Controllers\SubjectAllocationController;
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

        // ── Academic Classes (session-scoped index/store, shallow for show/update/destroy) ──
        Route::resource('sessions.academic-classes', AcademicClassController::class)
            ->shallow()
            ->only(['index', 'show', 'store', 'update', 'destroy']);

        // ── Academic Class Subjects ───────────────────────────────────────────
        Route::resource('academic-classes.subjects', SubjectAllocationController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // ── Academic Class Students ───────────────────────────────────────────
        Route::get('academic-classes/{academic_class}/students', [AcademicClassStudentsController::class, 'index'])
            ->name('academic-classes.students.index');
    });
