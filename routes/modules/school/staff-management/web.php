<?php

use App\Features\StaffManagement;
use App\Modules\School\StaffManagement\Http\Controllers\AppointmentController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentStaffController;
use App\Modules\School\StaffManagement\Http\Controllers\StaffProfileController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(StaffManagement::class)])
    ->prefix('staff-management')
    ->name('staff-management.')
    ->group(function () {

        // Department Management (dialog-only — no create/edit/destroy pages)
        Route::resource('departments', DepartmentController::class)
            ->except(['create', 'edit', 'destroy']);

        // Department Status Change
        Route::patch('departments/{department}/status', [DepartmentController::class, 'changeStatus'])
            ->name('departments.change-status');

        // Department Staff
        Route::get('departments/{department}/staff', [DepartmentStaffController::class, 'index'])
            ->name('departments.staff.index');
        Route::post('departments/{department}/staff', [DepartmentStaffController::class, 'store'])
            ->name('departments.staff.store');

        // Staff Profile Management (dialog-only — no create/edit pages)
        Route::resource('staff', StaffProfileController::class)
            ->except(['create', 'edit', 'destroy']);

        Route::patch('staff/{staff}/status', [StaffProfileController::class, 'changeStatus'])
            ->name('staff.change-status');

        // Appointments
        Route::get('appointments', [AppointmentController::class, 'overview'])
            ->name('appointments.overview');
        Route::get('appointments/{context_type}', [AppointmentController::class, 'index'])
            ->name('appointments.index')
            ->where('context_type', 'department|division|academic_class|subject|library|school|history');
        Route::get('appointments/{context_type}/{item}', [AppointmentController::class, 'show'])
            ->name('appointments.show')
            ->where('context_type', 'department|division|academic_class|subject|library');
        Route::post('appointments', [AppointmentController::class, 'store'])
            ->name('appointments.store');
        Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy'])
            ->name('appointments.destroy');
    });
