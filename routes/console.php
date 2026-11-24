<?php

use App\Modules\School\LibraryManagement\Console\Commands\ExpireReservations;
use App\Modules\School\SystemSettings\Actions\GenerateCityWeatherReport;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Application queue related commands.
 */
Schedule::command('queue:restart')
    ->daily()
    ->at('00:00')
    ->evenInMaintenanceMode()
    ->runInBackground();

Schedule::command(ExpireReservations::class)
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Created as a cron job on cpanel to run every 5 minutes, but can be enabled here if you prefer to manage via Laravel scheduler instead.
// Schedule::command('
//     queue:work
//     database
//     --queue=default,notifications,emails
//     --max-jobs=1000
//     --max-time=1800
//     --timeout=60
//     --sleep=3
//     --tries=3
// ')
//     ->everyMinute()
//     ->evenInMaintenanceMode()
//     ->runInBackground();

Schedule::command('pulse:restart')
    ->daily()
    ->at('00:00')
    ->evenInMaintenanceMode()
    ->runInBackground();

Schedule::command('pulse:check')
    ->hourly()
    ->evenInMaintenanceMode()
    ->runInBackground();

/**
 * Application custom actions.
 */
Schedule::call(new GenerateCityWeatherReport)
    ->everyFiveMinutes()
    ->evenInMaintenanceMode();

/**
 * Application database clean-up commands.
 */
Schedule::command('telescope:prune --hours=48')
    ->daily()
    ->at('04:00')
    ->evenInMaintenanceMode()
    ->runInBackground();

Schedule::command('sanctum:prune-expired --hours=24')
    ->daily()
    ->evenInMaintenanceMode()
    ->runInBackground();

Schedule::command('queue:prune-batches --hours=48 --unfinished=72 --cancelled=72')
    ->daily()
    ->evenInMaintenanceMode()
    ->runInBackground();

/**
 * Custom command from modules.
 */
Schedule::command('terms:sync-status')
    ->dailyAt('04:00')
    ->evenInMaintenanceMode()
    ->runInBackground();

/**
 * Subscription lifecycle commands.
 */
Schedule::command('subscriptions:process-statuses')
    ->dailyAt('01:00')
    ->evenInMaintenanceMode()
    ->runInBackground();

Schedule::command('subscriptions:process-auto-renewals')
    ->dailyAt('01:30')
    ->evenInMaintenanceMode()
    ->runInBackground();
