<?php

use App\Features\FormManagement;
use App\Modules\Universal\FormManagement\Https\Controllers\FormController;
use App\Modules\Universal\FormManagement\Https\Controllers\FormFieldController;
use App\Modules\Universal\FormManagement\Https\Controllers\FormSubmissionController;
use App\Modules\School\FormManagement\Http\Controllers\SchoolFormController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

// ── Public Form Routes (no auth required) ─────────────────────────────────────
Route::name('form-management.')->group(function () {
    Route::get('forms/{uuid}', [FormController::class, 'publicShow'])
        ->name('forms.public.show');
    Route::post('forms/{form}/submit', [FormSubmissionController::class, 'store'])
        ->name('forms.public.submit');

    // ── Submission Tracking (public, no auth required) ─────────────────────
    Route::get('submissions/track', [FormSubmissionController::class, 'trackIndex'])
        ->name('submissions.track');
});

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(FormManagement::class)])
    ->prefix('form-management')
    ->name('form-management.')
    ->group(function () {

        // ── School Forms (entity-scoped: index, create, store) ─────────────
        Route::resource('forms', SchoolFormController::class)
            ->only(['index', 'create', 'store']);

        // ── Forms (generic: show, edit, update, destroy) ───────────────────
        Route::resource('forms', FormController::class)
            ->only(['show', 'edit', 'update', 'destroy']);
        Route::post('forms/{form}/duplicate', [FormController::class, 'duplicate'])
            ->name('forms.duplicate');
        Route::patch('forms/{form}/change-status', [FormController::class, 'changeStatus'])
            ->name('forms.change-status');

        // ── Form Fields (nested under forms) ───────────────────────────────
        Route::get('forms/{form}/fields', [FormFieldController::class, 'index'])
            ->name('forms.fields.index');
        Route::put('forms/{form}/fields/sync', [FormFieldController::class, 'sync'])
            ->name('forms.fields.sync');
        Route::post('fields/{formField}/duplicate', [FormFieldController::class, 'duplicate'])
            ->name('fields.duplicate');
        Route::delete('fields/{formField}', [FormFieldController::class, 'destroy'])
            ->name('fields.destroy');

        // ── Form Submissions (nested under forms) ─────────────────────────
        Route::resource('forms.submissions', FormSubmissionController::class)
            ->only(['index', 'show'])
            ->shallow()
            ->parameters(['submissions' => 'formSubmission']);
        Route::patch('forms/{form}/submissions/bulk-update', [FormSubmissionController::class, 'bulkUpdate'])
            ->name('forms.submissions.bulk-update');
        Route::patch('submissions/{formSubmission}/change-status', [FormSubmissionController::class, 'changeStatus'])
            ->name('submissions.change-status');
        Route::post('submissions/{formSubmission}/reviews', [FormSubmissionController::class, 'storeReview'])
            ->name('submissions.store-review');
        Route::get('submissions/{formSubmission}/export-csv', [FormSubmissionController::class, 'exportCsv'])
            ->name('submissions.export-csv');
        Route::get('submissions/{formSubmission}/download-file', [FormSubmissionController::class, 'downloadFile'])
            ->name('submissions.download-file');

    });
