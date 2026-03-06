<?php

use App\Modules\School\StaffManagement\Http\Controllers\DepartmentController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentRoleController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentStaffController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentStaffRoleController;
use App\Modules\School\StaffManagement\Http\Controllers\DepartmentStaffRoleStatusController;
use App\Modules\School\StaffManagement\Http\Controllers\StaffProfileController;
use App\Features\StaffManagement;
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

        // Department Roles (Spatie roles assigned to the department itself)
        Route::put('departments/{department}/roles', [DepartmentRoleController::class, 'update'])
            ->name('departments.roles.update');

        // Department Staff
        Route::get('departments/{department}/staff', [DepartmentStaffController::class, 'index'])
            ->name('departments.staff.index');
        Route::post('departments/{department}/staff', [DepartmentStaffController::class, 'store'])
            ->name('departments.staff.store');

        // Department Staff Model-Scoped Roles
        Route::put('departments/{department}/staff/{user}/roles', [DepartmentStaffRoleController::class, 'update'])
            ->name('departments.staff.roles.update');
        Route::delete('departments/{department}/staff/{user}/roles', [DepartmentStaffRoleController::class, 'destroy'])
            ->name('departments.staff.roles.destroy');

        // Department Staff Model-Scoped Role Status
        Route::patch('departments/{department}/staff/{user}/roles/{scopedRole}/status', [DepartmentStaffRoleStatusController::class, 'update'])
            ->name('departments.staff.roles.status.update');

        // Staff Profile Management (dialog-only — no create/edit pages)
        Route::resource('staff', StaffProfileController::class)
            ->except(['create', 'edit', 'destroy']);

        Route::patch('staff/{staff}/status', [StaffProfileController::class, 'changeStatus'])
            ->name('staff.change-status');
    });
