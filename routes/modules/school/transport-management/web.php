<?php

use App\Features\TransportManagement;
use App\Modules\School\TransportManagement\Http\Controllers\DriverProfileController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportScheduleController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportRouteController;
use App\Modules\School\TransportManagement\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(TransportManagement::class)])
    ->prefix('transport-management')
    ->name('transport-management.')
    ->group(function () {
        Route::resource('driver-profiles', DriverProfileController::class)
            ->except(['create', 'edit', 'show']);

        Route::patch('driver-profiles/{driver_profile}/activate', [DriverProfileController::class, 'activate'])
            ->name('driver-profiles.activate');

        Route::resource('vehicles', VehicleController::class)
            ->except(['create', 'edit', 'show', 'destroy']);

        Route::patch('vehicles/{vehicle}/status', [VehicleController::class, 'changeStatus'])
            ->name('vehicles.change-status');

        Route::resource('transport-routes', TransportRouteController::class)
            ->except(['create', 'edit', 'show', 'destroy']);

        Route::patch('transport-routes/{transport_route}/status', [TransportRouteController::class, 'changeStatus'])
            ->name('transport-routes.change-status');

        Route::resource('transport-schedules', TransportScheduleController::class)
            ->except(['create', 'edit', 'show', 'destroy']);
    });
