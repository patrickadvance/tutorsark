<?php

use App\Features\UserManagement;
use App\Modules\School\UserManagement\Http\Controllers\Api\RoleController;
use App\Modules\School\UserManagement\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth:sanctum', 'verified', EnsureFeaturesAreActive::using(UserManagement::class)])
    ->prefix('user-management')
    ->name('user-management.')
    ->group(function () {
        Route::get('/users', UserController::class)->name('users.index');
        Route::get('/roles', RoleController::class)->name('roles.index');
    });
