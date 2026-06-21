<?php

use App\Features\HostelManagement;
use App\Modules\School\HostelManagement\Http\Controllers\HostelAllocationController;
use App\Modules\School\HostelManagement\Http\Controllers\HostelController;
use App\Modules\School\HostelManagement\Http\Controllers\HostelRoomController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(HostelManagement::class)])
    ->prefix('hostel-management')
    ->name('hostel-management.')
    ->group(function () {
        Route::resource('hostels', HostelController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('hostels/{hostel}', [HostelController::class, 'show'])
            ->name('hostels.show');

        Route::patch('hostels/{hostel}/status', [HostelController::class, 'changeStatus'])
            ->name('hostels.change-status');

        Route::resource('hostels/{hostel}/hostel-rooms', HostelRoomController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['hostel-rooms' => 'hostel_room']);

        Route::patch('hostels/{hostel}/hostel-rooms/{hostel_room}/status', [HostelRoomController::class, 'changeStatus'])
            ->name('hostel-rooms.change-status');

        Route::resource('hostels/{hostel}/hostel-rooms/{hostel_room}/allocations', HostelAllocationController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['allocations' => 'allocation']);

        Route::patch('hostel-allocations/{allocation}/status', [HostelAllocationController::class, 'changeStatus'])
            ->name('hostel-allocations.change-status');

        Route::get('hostel-allocations', [HostelAllocationController::class, 'allAllocations'])
            ->name('hostel-allocations.index');
    });
