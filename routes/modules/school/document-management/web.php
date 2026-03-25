<?php

declare(strict_types=1);

use App\Features\DocumentManagement;
use App\Modules\School\DocumentManagement\Http\Controllers\DocumentController;
use App\Modules\School\DocumentManagement\Http\Controllers\DocumentRequirementController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(DocumentManagement::class)])
    ->prefix('document-management')
    ->name('document-management.')
    ->group(function () {

        // Document requirement management page
        Route::get('document-requirements', [DocumentRequirementController::class, 'index'])
            ->name('document-requirements.index');

        // Document CRUD + download/preview
        Route::post('documents', [DocumentController::class, 'store'])
            ->name('documents.store');

        Route::put('documents/{document}', [DocumentController::class, 'update'])
            ->name('documents.update');

        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])
            ->name('documents.destroy');

        Route::get('documents/{document}/download', [DocumentController::class, 'download'])
            ->name('documents.download');

        Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])
            ->name('documents.preview');

        // Document requirement CRUD
        Route::post('document-requirements', [DocumentRequirementController::class, 'store'])
            ->name('document-requirements.store');

        Route::put('document-requirements/{requirement}', [DocumentRequirementController::class, 'update'])
            ->name('document-requirements.update');

        Route::delete('document-requirements/{requirement}', [DocumentRequirementController::class, 'destroy'])
            ->name('document-requirements.destroy');
    });
