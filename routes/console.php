<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Application database clean-up commands.
 */

Schedule::command('passport:purge')
    ->hourly()
    ->evenInMaintenanceMode()
    ->runInBackground();
