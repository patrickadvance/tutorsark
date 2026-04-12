<?php

use App\Features\StudentManagement;
use App\Modules\School\StudentManagement\Http\Controllers\AcademicStudentController;
use App\Modules\School\StudentManagement\Http\Controllers\FeeInvoiceDownloadController;
use App\Modules\School\StudentManagement\Http\Controllers\GuardianController;
use App\Modules\School\StudentManagement\Http\Controllers\StudentCommunicationController;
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
            ->only(['store', 'show', 'update']);

        Route::patch('academic-students/{academic_student}/status', [AcademicStudentController::class, 'changeStatus'])
            ->name('academic-students.change-status');

        Route::post('academic-students/{academic_student}/generate-fees', [AcademicStudentController::class, 'generateFees'])
            ->name('academic-students.generate-fees');

        Route::post('academic-students/{academic_student}/optional-fee', [AcademicStudentController::class, 'addOptionalFee'])
            ->name('academic-students.optional-fee');

        Route::get('academic-students/{academic_student}/terms/{term}/fees', [AcademicStudentController::class, 'fees'])
            ->name('academic-students.fees');

        Route::get('academic-students/{academic_student}/terms/{term}/fees/download', FeeInvoiceDownloadController::class)
            ->name('academic-students.fees.download');

        // Communication Book (nested under academic student)
        Route::get('academic-students/{academic_student}/communications', [StudentCommunicationController::class, 'index'])
            ->name('academic-students.communications.index');

        Route::post('academic-students/{academic_student}/communications', [StudentCommunicationController::class, 'store'])
            ->name('academic-students.communications.store');

        Route::patch('academic-students/{academic_student}/communications/{communication}/acknowledge', [StudentCommunicationController::class, 'acknowledge'])
            ->name('academic-students.communications.acknowledge');

        Route::delete('academic-students/{academic_student}/communications/{communication}', [StudentCommunicationController::class, 'destroy'])
            ->name('academic-students.communications.destroy');

    });
