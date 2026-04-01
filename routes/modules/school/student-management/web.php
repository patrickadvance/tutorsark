<?php

use App\Features\StudentManagement;
use App\Modules\School\StudentManagement\Http\Controllers\AcademicStudentController;
use App\Modules\School\StudentManagement\Http\Controllers\GuardianController;
use App\Modules\School\StudentManagement\Http\Controllers\StudentProfileController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(StudentManagement::class)])
    ->prefix('student-management')
    ->name('student-management.')
    ->group(function () {

        // Student Profiles (dialog-only — no create/edit pages)
        Route::resource('students', StudentProfileController::class)
            ->except(['create', 'edit', 'destroy']);

        Route::patch('students/{student}/status', [StudentProfileController::class, 'changeStatus'])
            ->name('students.change-status');

        // Guardians (nested under student)
        Route::resource('students/{student}/guardians', GuardianController::class)
            ->only(['store', 'update', 'destroy']);

        // Academic Students / Enrollments (no standalone index — managed via class pages)
        Route::resource('academic-students', AcademicStudentController::class)
            ->only(['store', 'update']);

        Route::patch('academic-students/{academic_student}/status', [AcademicStudentController::class, 'changeStatus'])
            ->name('academic-students.change-status');


    });
