<?php

use App\Modules\School\SystemSettings\Http\Controllers\Api\CityWeatherController;
use App\Modules\School\SystemSettings\Http\Controllers\WeatherController;
use Illuminate\Support\Facades\Route;

// Weather API routes
Route::middleware(['auth:sanctum'])
    ->prefix('system-settings')
    ->name('system-settings.')
    ->group(function () {
        Route::prefix('weather')
            ->name('weather.')
            ->group(function () {
                // These endpoints are used by the frontend to display current weather and location-based weather without needing to manage CityWeather records.
                Route::get('/current', [WeatherController::class, 'getCurrentWeather'])->name('current');
                Route::get('/current-location', [WeatherController::class, 'getCurrentLocationWeather'])->name('current-location');

                // CityWeather API routes
                Route::get('/', [CityWeatherController::class, 'index'])->name('index');
                Route::get('/{cityWeather}', [CityWeatherController::class, 'show'])->name('show');
                Route::patch('/{cityWeather}', [CityWeatherController::class, 'update'])->name('update');
            });
    });
