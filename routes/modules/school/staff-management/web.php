<?php

use App\Features\StaffManagement;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentStaffController;
use App\Modules\School\StaffManagement\Http\Controllers\RoleAssignmentController;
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

        // Role Assignments
        Route::get('role-assignments', [RoleAssignmentController::class, 'overview'])
            ->name('role-assignments.overview');
        Route::get('role-assignments/{context_type}', [RoleAssignmentController::class, 'index'])
            ->name('role-assignments.index')
            ->where('context_type', 'department|division|academic_class|subject|library|history');
        Route::get('role-assignments/{context_type}/{item}', [RoleAssignmentController::class, 'show'])
            ->name('role-assignments.show')
            ->where('context_type', 'department|division|academic_class|subject|library');
        Route::post('role-assignments', [RoleAssignmentController::class, 'store'])
            ->name('role-assignments.store');
        Route::delete('role-assignments/{role_assignment}', [RoleAssignmentController::class, 'destroy'])
            ->name('role-assignments.destroy');
    });
