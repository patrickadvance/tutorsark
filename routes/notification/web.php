<?php

use App\Http\Controllers\School\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Notifications Page
    Route::get('notifications', NotificationController::class)
        ->middleware(['verified'])
        ->name('notifications.page');
});