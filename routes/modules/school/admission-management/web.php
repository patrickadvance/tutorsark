<?php

use App\Features\AdmissionManagement;
use App\Modules\School\AdmissionManagement\Http\Controllers\AdmissionApplicationController;
use App\Modules\School\AdmissionManagement\Http\Controllers\AdmissionController;
use App\Modules\School\AdmissionManagement\Http\Controllers\AdmissionResponseController;
use App\Modules\School\AdmissionManagement\Http\Controllers\AdmissionScheduleController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

// Public admission routes — no auth required
Route::middleware([EnsureFeaturesAreActive::using(AdmissionManagement::class)])
    ->prefix('admissions')
    ->name('admission-management.')
    ->group(function () {
        // Schedule directory
        Route::get('/', [AdmissionApplicationController::class, 'directory'])
            ->name('applications.directory');

        // Legacy generic form — kept for backward compat
        Route::get('apply', [AdmissionApplicationController::class, 'apply'])
            ->name('applications.apply');

        Route::post('apply', [AdmissionApplicationController::class, 'store'])
            ->name('applications.store');

        // Application tracking
        Route::get('track', [AdmissionApplicationController::class, 'trackIndex'])
            ->name('applications.track');

        // Payment submission (applicant submits bank reference)
        Route::get('{reference}/pay', [AdmissionApplicationController::class, 'paymentForm'])
            ->name('applications.pay');

        Route::post('{reference}/pay', [AdmissionApplicationController::class, 'submitPayment'])
            ->name('applications.pay.store');

        // Schedule-specific application form (must come after named static segments)
        Route::get('{slug}/apply', [AdmissionApplicationController::class, 'applyToSchedule'])
            ->name('schedules.apply');

        Route::post('{slug}/apply', [AdmissionApplicationController::class, 'storeForSchedule'])
            ->name('schedules.submit');

        // Student acceptance / rejection of an admission offer (no auth)
        Route::get('offers/{token}/respond', [AdmissionResponseController::class, 'show'])
            ->name('admissions.respond');

        Route::post('offers/{token}/accept', [AdmissionResponseController::class, 'accept'])
            ->name('admissions.accept');

        Route::post('offers/{token}/reject', [AdmissionResponseController::class, 'reject'])
            ->name('admissions.reject');
    });

// Authenticated / staff routes
Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(AdmissionManagement::class)])
    ->prefix('admission-management')
    ->name('admission-management.')
    ->group(function () {

        Route::resource('applications', AdmissionApplicationController::class, ['only' => ['index', 'show']]);

        Route::patch('applications/{application}/status', [AdmissionApplicationController::class, 'changeStatus'])
            ->name('applications.change-status');

        Route::post('applications/{application}/reviews', [AdmissionApplicationController::class, 'storeReview'])
            ->name('applications.reviews.store');

        Route::post('applications/{application}/admit', [AdmissionController::class, 'store'])
            ->name('admissions.grant');

        Route::resource('admissions', AdmissionController::class, ['only' => ['index', 'show']]);

        // Admission schedule management
        Route::resource('schedules', AdmissionScheduleController::class, ['only' => ['index', 'create', 'show', 'store', 'edit', 'update', 'destroy']]);

        Route::patch('schedules/{schedule}/toggle-active', [AdmissionScheduleController::class, 'toggleActive'])
            ->name('schedules.toggle-active');
    });
