<?php

use Illuminate\Support\Facades\Route;
use App\Modules\School\UserManagement\Http\Controllers\RoleController;
use App\Modules\School\UserManagement\Http\Controllers\UserController;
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

  // Users Management
  Route::resource('users', UserController::class);
  Route::patch('users/{user}/toggle-verification', [UserController::class, 'toggleVerification'])
      ->name('users.toggle-verification');
  Route::post('users/{user}/impersonate', [UserController::class, 'impersonate'])
      ->name('users.impersonate');
  Route::post('stop-impersonating', [UserController::class, 'stopImpersonating'])
      ->name('users.stop-impersonating');

        
  // Roles Management
  Route::resource('roles', RoleController::class);
 
  // Permissions Management  
  Route::resource('permissions', PermissionController::class)->only(['index', 'show']);
});
