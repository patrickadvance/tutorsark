<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Staff (Platform) Web Routes — staff.tutorsark.test
|--------------------------------------------------------------------------
|
| These routes are ONLY registered on the STAFF_DOMAIN central host.
| Every route here is protected by:
|   - web session middleware
|   - auth (central guard)
|   - staff.only  (EnsureIsPlatformStaff — platform roles only)
|
*/

Route::get('/', function () {
    return redirect()->route('staff.dashboard');
})->name('home');

Route::middleware(['auth', 'staff.only'])->group(function () {

    Route::get('dashboard', function () {
        return Inertia::render('staff/Dashboard');
    })->name('dashboard');

});
