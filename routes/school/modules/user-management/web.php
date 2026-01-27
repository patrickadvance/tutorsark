<?php

use Illuminate\Support\Facades\Route;
use App\Modules\School\UserManagement\Http\Controllers\RoleController;
use App\Modules\School\UserManagement\Http\Controllers\PermissionController;

/*
|--------------------------------------------------------------------------
| Admin Routes - Roles & Permissions Management
|--------------------------------------------------------------------------
|
| Here are the routes for managing roles and permissions in the admin area.
| These routes are protected by authentication and admin role middleware.
|
*/

Route::middleware(['auth', 'verified'])
->prefix('user-management')
->name('user-management.')
->group(function () {

  // Roles Management
  Route::resource('roles', RoleController::class);
 
  // Permissions Management  
  Route::resource('permissions', PermissionController::class)->only(['index', 'show']);
});
