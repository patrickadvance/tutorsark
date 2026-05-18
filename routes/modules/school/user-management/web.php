<?php

use App\Features\UserManagement;
use App\Modules\School\UserManagement\Http\Controllers\UserController;
use App\Modules\School\UserManagement\Http\Controllers\UserInvitationController;
use App\Modules\School\UserManagement\Http\Controllers\UserRoleController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(UserManagement::class)])
->prefix('user-management')
->name('user-management.')
->group(function () {

  // Users Management (read-only; users join via invitation)
  Route::resource('users', UserController::class)->only(['index', 'show']);
  Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
      ->name('users.toggle-active');
  Route::post('users/{user}/send-password-reset', [UserController::class, 'sendPasswordReset'])
      ->name('users.send-password-reset');
  Route::post('users/{user}/resend-verification', [UserController::class, 'resendVerification'])
      ->name('users.resend-verification');
  Route::post('users/{user}/impersonate', [UserController::class, 'impersonate'])
      ->name('users.impersonate');
  Route::post('stop-impersonating', [UserController::class, 'stopImpersonating'])
      ->name('users.stop-impersonating');

  // User Global Role Assignment
  Route::put('users/{user}/roles', [UserRoleController::class, 'update'])
      ->name('users.roles.update');
  Route::delete('users/{user}/roles/{role}', [UserRoleController::class, 'destroy'])
      ->name('users.roles.destroy');

  // User Invitations
  Route::resource('user-invitations', UserInvitationController::class)->only(['index', 'store', 'destroy']);
  Route::post('user-invitations/{userInvitation}/resend', [UserInvitationController::class, 'resend'])
      ->name('user-invitations.resend');
});
