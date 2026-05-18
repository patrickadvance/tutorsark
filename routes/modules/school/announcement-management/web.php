<?php

use App\Features\AnnouncementManagement;
use App\Modules\School\AnnouncementManagement\Http\Controllers\AnnouncementController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(AnnouncementManagement::class)])
    ->prefix('announcement-management')
    ->name('announcement-management.')
    ->group(function () {

        Route::get('announcements', [AnnouncementController::class, 'index'])
            ->name('announcements.index');

        Route::get('announcements/create', [AnnouncementController::class, 'create'])
            ->name('announcements.create');

        Route::post('announcements', [AnnouncementController::class, 'store'])
            ->name('announcements.store');

        Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])
            ->name('announcements.show');

        Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])
            ->name('announcements.destroy');
    });
