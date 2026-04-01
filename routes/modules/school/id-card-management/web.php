<?php

use App\Features\IdCardManagement;
use App\Modules\School\IdCardManagement\Http\Controllers\IdCardController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(IdCardManagement::class)])
    ->prefix('id-card-management')
    ->name('id-card-management.')
    ->group(function () {

        // Index — list all issued cards
        Route::get('cards', [IdCardController::class, 'index'])
            ->name('index');

        // Issue to staff (manual only — students auto-issued on enrollment)
        Route::post('staff/{staff}/issue', [IdCardController::class, 'issueForStaff'])
            ->name('staff.issue');

        // Issue to academic student enrollment (manual re-issue)
        Route::post('academic-students/{student}/issue', [IdCardController::class, 'issueForStudent'])
            ->name('academic-students.issue');

        // Revoke / change status (replaces separate revoke + activate routes)
        Route::patch('id-cards/{idCard}/status', [IdCardController::class, 'changeStatus'])
            ->name('id-cards.change-status');

        // Update card details (RFID UID)
        Route::patch('id-cards/{idCard}', [IdCardController::class, 'update'])
            ->name('id-cards.update');

        // Download PDF
        Route::get('id-cards/{idCard}/download', [IdCardController::class, 'download'])
            ->name('id-cards.download');
    });
