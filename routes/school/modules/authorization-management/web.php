<?php

use Illuminate\Support\Facades\Route;
use App\Modules\School\AuthorizationManagement\Http\Controllers\RoleController;
use App\Modules\School\AuthorizationManagement\Http\Controllers\PermissionController;

Route::middleware(['auth', 'verified'])
->prefix('authorization-management')
->name('authorization-management.')
->group(function () {

  // Roles Management
  Route::resource('roles', RoleController::class);

  // Permissions Management
  Route::resource('permissions', PermissionController::class)->only(['index', 'show']);
});
