<?php

use App\Features\TimetableManagement;
use App\Modules\School\TimetableManagement\Http\Controllers\StaffTimetableController;
use App\Modules\School\TimetableManagement\Http\Controllers\TimetableController;
use App\Modules\School\TimetableManagement\Http\Controllers\TimetableEntryController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(TimetableManagement::class)])
    ->prefix('timetable-management')
    ->name('timetable-management.')
    ->group(function () {

        // ── Show the weekly grid ──────────────────────────────────────────────
        Route::get('timetables/{timetable}', [TimetableController::class, 'show'])
            ->name('timetables.show');

        // ── Publish a timetable ───────────────────────────────────────────────
        Route::post('timetables/{timetable}/publish', [TimetableController::class, 'publish'])
            ->name('timetables.publish');

        // ── Assign / clear a slot ─────────────────────────────────────────────
        Route::post(
            'timetables/{timetable}/entries',
            [TimetableEntryController::class, 'store']
        )->name('timetables.entries.store');

        Route::delete(
            'timetables/{timetable}/entries/{timetable_entry}',
            [TimetableEntryController::class, 'destroy']
        )->name('timetables.entries.destroy');

        // ── Staff timetables (admin view) ─────────────────────────────────────
        Route::get('staff', [StaffTimetableController::class, 'index'])
            ->name('staff.index');

        Route::get('staff/{staff}', [StaffTimetableController::class, 'show'])
            ->name('staff.show');

        Route::get('staff/{staff}/download', [StaffTimetableController::class, 'download'])
            ->name('staff.download');
    });
