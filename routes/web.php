<?php

use Inertia\Inertia;
use Laravel\Fortify\Features;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserImpersonationController;
use App\Http\Controllers\Auth\Passport\AuthorizationController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['guest'])->group(function () {

    
});

Route::middleware(['auth'])->group(function () {
    // Dashboard Route
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard');
    })->middleware(['verified'])->name('dashboard');

    // User Impersonation Routes (Central App)
    Route::post('/schools/{school}/users/{user}/impersonate', UserImpersonationController::class)
        ->name('users.impersonate');

    require __DIR__ . '/settings.php';
});

require __DIR__ . '/auth.php';
