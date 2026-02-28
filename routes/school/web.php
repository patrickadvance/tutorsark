<?php

declare(strict_types=1);

use App\Http\Controllers\School\ImpersonationController;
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

Route::middleware(['auth'])->group(function () {
    // Dashboard Route
    Route::get('dashboard', function () {
        return Inertia::render('school/Dashboard');
    })->middleware(['auth', 'verified'])->name('dashboard');

    // User Impersonation
    Route::get('/impersonate/{token}', ImpersonationController::class)
        ->name('impersonate');
});

require __DIR__.'/../auth.php';
require __DIR__.'/modules/user-management/web.php';
require __DIR__.'/modules/system-settings/web.php';
require __DIR__.'/modules/session-management/web.php';
require __DIR__.'/modules/class-management/web.php';
