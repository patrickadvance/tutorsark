<?php

use App\Modules\Central\DeveloperAccess\Http\Controllers\DeveloperAccessApplicationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'staff.only'])
    ->prefix('developer-access-applications')
    ->name('developer-access-applications.')
    ->group(function () {
        Route::get('/', [DeveloperAccessApplicationController::class, 'index'])
            ->name('index');

        Route::get('/{application}', [DeveloperAccessApplicationController::class, 'show'])
            ->name('show');

        Route::post('/{application}/approve', [DeveloperAccessApplicationController::class, 'approve'])
            ->name('approve');

        Route::post('/{application}/reject', [DeveloperAccessApplicationController::class, 'reject'])
            ->name('reject');
    });
