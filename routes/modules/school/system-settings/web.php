<?php

use App\Modules\School\SystemSettings\Http\Controllers\WeatherController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', EnsureFeaturesAreActive::using('weather-settings')])
    ->prefix('system-settings')
    ->name('system-settings.')
    ->group(function () {

        Route::prefix('weather')
            ->name('weather.')
            ->group(function () {

                Route::get('/', [WeatherController::class, 'index'])
                    ->name('index')
                    ->middleware('permission:weather.view');

                Route::patch('/update', [WeatherController::class, 'update'])
                    ->name('update')
                    ->middleware('permission:weather.manage');

                Route::delete('/cities/{cityWeather:uuid}', [WeatherController::class, 'destroy'])
                    ->name('cities.destroy')
                    ->middleware('permission:weather.manage');
            });
    });
