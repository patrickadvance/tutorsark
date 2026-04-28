<?php

use App\Http\Controllers\UserImpersonationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['guest'])->group(function () {});

Route::middleware(['auth'])->group(function () {
    // Dashboard Route
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard');
    })->middleware(['verified'])->name('dashboard');

    // User Impersonation Routes (Central App)
    Route::post('/schools/{school}/users/{user}/impersonate', UserImpersonationController::class)
        ->name('users.impersonate');
});

require __DIR__.'/notification/web.php';
require __DIR__.'/auth.php';
require __DIR__.'/modules/central/developer-access/web.php';
