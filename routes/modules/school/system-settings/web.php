<?php

use App\Features\SystemSettings;
use App\Modules\School\SystemSettings\Http\Controllers\SchoolConfigurationController;
use App\Modules\School\SystemSettings\Http\Controllers\SchoolInfoController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', EnsureFeaturesAreActive::using(SystemSettings::class)])
    ->prefix('system-settings')
    ->name('system-settings.')
    ->group(function () {

        Route::resource('configurations', SchoolConfigurationController::class)
            ->only(['index', 'store'])
            ->middleware([
                'index' => 'permission:school-configuration.view',
                'store' => 'permission:school-configuration.manage',
            ]);

        Route::resource('school-info', SchoolInfoController::class)
            ->only(['index', 'store'])
            ->middleware([
                'index' => 'permission:school-configuration.view',
                'store' => 'permission:school-configuration.manage',
            ]);

    });
