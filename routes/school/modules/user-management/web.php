<?php

use Illuminate\Support\Facades\Route;
use App\Modules\School\UserManagement\Http\Controllers\UserController;
use App\Modules\School\UserManagement\Http\Controllers\UserInvitationController;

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
});
