<?php

use App\Modules\School\StaffManagement\Http\Controllers\Api\DepartmentStaffController;
use App\Modules\School\StaffManagement\Http\Controllers\Api\DepartmentStaffRoleController;
use App\Features\StaffManagement;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth:api', 'verified', EnsureFeaturesAreActive::using(StaffManagement::class)])
    ->prefix('staff-management')
    ->name('staff-management.')
    ->group(function () {
        Route::get('departments/{department}/staff', DepartmentStaffController::class)
            ->name('departments.staff');

        Route::get('departments/{department}/staff/{user}/roles', DepartmentStaffRoleController::class)
            ->name('departments.staff.roles');
    });
