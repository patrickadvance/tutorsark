<?php

use Illuminate\Support\Facades\Route;
use App\Modules\School\UserManagement\Http\Controllers\RoleController;
use App\Modules\School\UserManagement\Http\Controllers\UserController;
use App\Modules\School\UserManagement\Http\Controllers\PermissionController;
use App\Modules\School\UserManagement\Http\Controllers\UserInvitationController;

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

  // Users Management (no create/store — users are added via invitations)
  Route::resource('users', UserController::class)->except(['create', 'store']);
  Route::patch('users/{user}/toggle-verification', [UserController::class, 'toggleVerification'])
      ->name('users.toggle-verification');
  Route::post('users/{user}/impersonate', [UserController::class, 'impersonate'])
      ->name('users.impersonate');
  Route::post('stop-impersonating', [UserController::class, 'stopImpersonating'])
      ->name('users.stop-impersonating');

  // User Invitations
  Route::resource('user-invitations', UserInvitationController::class)->only(['index', 'store', 'destroy']);
  Route::post('user-invitations/{userInvitation}/resend', [UserInvitationController::class, 'resend'])
      ->name('user-invitations.resend');

  // Roles Management
  Route::resource('roles', RoleController::class);

  // Permissions Management
  Route::resource('permissions', PermissionController::class)->only(['index', 'show']);
});
