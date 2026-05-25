<?php

use App\Features\TransportManagement;
use App\Modules\School\TransportManagement\Http\Controllers\DriverProfileController;
use App\Modules\School\TransportManagement\Http\Controllers\Terms\TransportScheduleController as TermTransportScheduleController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportEnrollmentController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportInvoiceController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportRouteController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportScheduleController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules\EnrollmentController;
use App\Modules\School\TransportManagement\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(TransportManagement::class)])
    ->prefix('transport-management')
    ->name('transport-management.')
    ->group(function () {
        Route::get('terms/{term}/transport-schedules', [TermTransportScheduleController::class, '__invoke'])
            ->name('terms.transport-schedules.index');
        
        Route::resource('driver-profiles', DriverProfileController::class)
            ->except(['create', 'edit', 'show']);

        Route::patch('driver-profiles/{driver_profile}/activate', [DriverProfileController::class, 'activate'])
            ->name('driver-profiles.activate');

        Route::resource('vehicles', VehicleController::class)
            ->only(['index', 'store', 'update']);

        Route::patch('vehicles/{vehicle}/status', [VehicleController::class, 'changeStatus'])
            ->name('vehicles.change-status');

        Route::resource('transport-routes', TransportRouteController::class)
            ->only(['index', 'store', 'update']);

        Route::patch('transport-routes/{transport_route}/status', [TransportRouteController::class, 'changeStatus'])
            ->name('transport-routes.change-status');

        Route::resource('transport-schedules/{transport_schedule}/enrollments', EnrollmentController::class)
            ->only(['index', 'store']);

        Route::patch('transport-schedules/{transport_schedule}/enrollments/{enrollment}/status', [EnrollmentController::class, 'changeStatus'])
            ->name('transport-schedules.enrollments.change-status');

        Route::resource('transport-schedules', TransportScheduleController::class)
            ->only(['index', 'show', 'store', 'update']);

        Route::get('transport-enrollments', [TransportEnrollmentController::class, 'index'])
            ->name('transport-enrollments.index');

        Route::resource('transport-invoices', TransportInvoiceController::class)
            ->only(['index', 'show']);

        Route::post('transport-invoices/{transport_invoice}/payments', [TransportInvoiceController::class, 'storePayment'])
            ->name('transport-invoices.payments.store');
    });
