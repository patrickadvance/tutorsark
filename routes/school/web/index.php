<?php

declare(strict_types=1);

use App\Http\Controllers\School\DashboardController;
use App\Http\Controllers\School\ImpersonationController;
use App\Http\Controllers\School\PortalSwitchController;
use App\Modules\School\UserManagement\Http\Controllers\UserInvitationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/
Route::get('/', function () {
    return Inertia::render('school/Welcome', [
        'canRegister' => false,
    ]);
})->name('home');

Route::middleware(['guest'])->group(function () {});

Route::middleware(['auth', 'verified'])->group(function () {
    // Subscription required landing page (must stay outside subscribed middleware)
    Route::get('subscription-required', function () {
        return Inertia::render('school/SubscriptionRequired');
    })->middleware(['verified'])->name('subscription.required');

    // School subscription management module (must stay outside subscribed middleware)
    require __DIR__.'/../../modules/school/subscription-management/web.php';

    Route::middleware(['subscribed'])->group(function () {
        // Dashboard Route
        Route::get('dashboard', DashboardController::class)
            ->middleware(['auth', 'verified'])
            ->name('dashboard');

        // User Impersonation
        Route::get('/impersonate/{token}', ImpersonationController::class)
            ->name('impersonate');

        // Portal Switcher
        Route::post('/portal/switch', PortalSwitchController::class)
            ->name('portal.switch');
    });
});

// ─── Public Invitation Routes ─────────────────────────────────────────────────
Route::get('invitations/{token}', [UserInvitationController::class, 'show'])
    ->name('invitations.show');

Route::post('invitations/{token}/accept', [UserInvitationController::class, 'accept'])
    ->middleware('auth')
    ->name('invitations.accept');

Route::post('invitations/{token}/register', [UserInvitationController::class, 'register'])
    ->name('invitations.register');

Route::post('invitations/{token}/decline', [UserInvitationController::class, 'decline'])
    ->name('invitations.decline');

require __DIR__.'/../../auth.php';

Route::middleware(['subscribed'])->group(function () {
    require __DIR__.'/../../notification/web.php';
    require __DIR__.'/../../modules/school/user-management/web.php';
    require __DIR__.'/../../modules/school/authorization-management/web.php';
    require __DIR__.'/../../modules/school/system-settings/web.php';
    require __DIR__.'/../../modules/school/session-management/web.php';
    require __DIR__.'/../../modules/school/class-management/web.php';
    require __DIR__.'/../../modules/school/staff-management/web.php';
    require __DIR__.'/../../modules/school/subject-management/web.php';
    require __DIR__.'/../../modules/school/student-management/web.php';
    require __DIR__.'/../../modules/school/admission-management/web.php';
    require __DIR__.'/../../modules/school/form-management/web.php';
    require __DIR__.'/../../modules/school/document-management/web.php';
    require __DIR__.'/../../modules/school/result-management/web.php';
    require __DIR__.'/../../modules/school/attendance-management/web.php';
    require __DIR__.'/../../modules/school/id-card-management/web.php';
    require __DIR__.'/../../modules/school/fees-management/web.php';
    require __DIR__.'/../../modules/school/finance-management/web.php';
    require __DIR__.'/../../modules/school/timetable-management/web.php';
    require __DIR__.'/../../modules/school/announcement-management/web.php';
    require __DIR__.'/../../modules/school/transport-management/web.php';
    require __DIR__.'/../../modules/school/library-management/web.php';
    require __DIR__.'/../../modules/school/hostel-management/web.php';
});
