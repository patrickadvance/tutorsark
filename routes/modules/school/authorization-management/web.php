<?php

use App\Features\AuthorizationManagement;
use App\Modules\School\AuthorizationManagement\Http\Controllers\PermissionController;
use App\Modules\School\AuthorizationManagement\Http\Controllers\RoleAssignmentController;
use App\Modules\School\AuthorizationManagement\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(AuthorizationManagement::class)])
    ->prefix('authorization-management')
    ->name('authorization-management.')
    ->group(function () {

        // Roles Management
        Route::resource('roles', RoleController::class)->except(['create', 'edit']);
        Route::put('roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->name('roles.syncPermissions');

        // Permissions Management
        Route::resource('permissions', PermissionController::class)->only(['index', 'show']);

        // Role Assignments (history log)
        Route::get('role-assignments', [RoleAssignmentController::class, 'index'])
            ->name('role-assignments.index');
    });
