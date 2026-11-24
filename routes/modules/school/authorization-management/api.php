<?php

use App\Features\AuthorizationManagement;
use App\Modules\School\AuthorizationManagement\Http\Controllers\Api\RoleController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth:sanctum', 'verified', EnsureFeaturesAreActive::using(AuthorizationManagement::class)])
    ->prefix('authorization-management')
    ->name('authorization-management.')
    ->group(function () {
        Route::get('/roles', RoleController::class)->name('roles.index');
    });
