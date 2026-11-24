<?php

use App\Features\StaffManagement;
use App\Modules\School\StaffManagement\Http\Controllers\Api\DepartmentStaffController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth:sanctum', 'verified', EnsureFeaturesAreActive::using(StaffManagement::class)])
    ->prefix('staff-management')
    ->name('staff-management.')
    ->group(function () {
        Route::get('departments/{department}/staff', DepartmentStaffController::class)
            ->name('departments.staff');
    });
