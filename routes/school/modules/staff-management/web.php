<?php

use App\Modules\School\StaffManagement\Http\Controllers\DepartmentController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentStaffController;
use App\Modules\School\StaffManagement\Http\Controllers\StaffProfileController;
use App\Features\StaffManagement;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(StaffManagement::class)])
    ->prefix('staff-management')
    ->name('staff-management.')
    ->group(function () {

        // Department Management (dialog-only — no create/edit pages)
        Route::resource('departments', DepartmentController::class)
            ->except(['create', 'edit']);

        // Department Staff
        Route::get('departments/{department}/staff', [DepartmentStaffController::class, 'index'])
            ->name('departments.staff.index');
        Route::post('departments/{department}/staff', [DepartmentStaffController::class, 'store'])
            ->name('departments.staff.store');

        // Staff Profile Management (dialog-only — no create/edit pages)
        Route::resource('staff', StaffProfileController::class)
            ->except(['create', 'edit', 'destroy']);

        Route::patch('staff/{staff}/status', [StaffProfileController::class, 'changeStatus'])
            ->name('staff-management.staff.change-status');
    });
