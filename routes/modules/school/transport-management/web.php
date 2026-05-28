<?php

use App\Features\TransportManagement;
use App\Modules\School\TransportManagement\Http\Controllers\TransportDashboardController;
use App\Modules\School\TransportManagement\Http\Controllers\DriverProfileController;
use App\Modules\School\TransportManagement\Http\Controllers\Terms\TransportScheduleController as TermTransportScheduleController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportEnrollmentController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportRouteController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportScheduleController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules\EnrollmentController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules\TransportTripAttendanceController;
use App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules\TransportTripController;
use App\Modules\School\TransportManagement\Http\Controllers\VehicleController;
use App\Modules\School\TransportManagement\Http\Controllers\VehicleFuelLogController;
use App\Modules\School\TransportManagement\Http\Controllers\VehicleMaintenanceController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(TransportManagement::class)])
    ->prefix('transport-management')
    ->name('transport-management.')
    ->group(function () {
        Route::get('dashboard', [TransportDashboardController::class, '__invoke'])
            ->name('dashboard');

        Route::get('terms/{term}/transport-schedules', [TermTransportScheduleController::class, '__invoke'])
            ->name('terms.transport-schedules.index');
        
        Route::resource('driver-profiles', DriverProfileController::class)
            ->except(['create', 'edit', 'show']);

        Route::patch('driver-profiles/{driver_profile}/activate', [DriverProfileController::class, 'activate'])
            ->name('driver-profiles.activate');

        Route::resource('vehicles', VehicleController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('vehicles/{vehicle}', [VehicleController::class, 'show'])
            ->name('vehicles.show');

        Route::patch('vehicles/{vehicle}/status', [VehicleController::class, 'changeStatus'])
            ->name('vehicles.change-status');

        Route::resource('vehicles/{vehicle}/fuel-logs', VehicleFuelLogController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['fuel-logs' => 'fuelLog']);

        Route::resource('vehicles/{vehicle}/maintenance', VehicleMaintenanceController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['maintenance' => 'maintenance']);

        Route::resource('transport-routes', TransportRouteController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::patch('transport-routes/{transport_route}/status', [TransportRouteController::class, 'changeStatus'])
            ->name('transport-routes.change-status');

        Route::resource('transport-schedules/{transport_schedule}/enrollments', EnrollmentController::class)
            ->only(['index', 'store', 'update']);

        Route::get('transport-enrollments/{enrollment}', [EnrollmentController::class, 'show'])
            ->name('transport-enrollments.show');

        Route::patch('transport-schedules/{transport_schedule}/enrollments/{enrollment}/status', [EnrollmentController::class, 'changeStatus'])
            ->name('transport-schedules.enrollments.change-status');

        // Trips
        Route::get('trips', [TransportTripController::class, 'allTrips'])
            ->name('trips.all');

        Route::get('trips/{transport_trip}', [TransportTripController::class, 'flatShow'])
            ->name('trips.flat-show');

        Route::resource('transport-schedules/{transport_schedule}/trips', TransportTripController::class)
            ->only(['index', 'store', 'show', 'update'])
            ->parameters(['trips' => 'transport_trip']);

        Route::patch('transport-schedules/{transport_schedule}/trips/{transport_trip}/status', [TransportTripController::class, 'changeStatus'])
            ->name('transport-schedules.trips.change-status');

        // Trip Attendance
        Route::post('transport-schedules/{transport_schedule}/trips/{transport_trip}/attendance', [TransportTripAttendanceController::class, 'store'])
            ->name('transport-schedules.trips.attendance.store');

        Route::resource('transport-schedules', TransportScheduleController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy']);

        Route::get('transport-enrollments', [TransportEnrollmentController::class, 'index'])
            ->name('transport-enrollments.index');
    });
