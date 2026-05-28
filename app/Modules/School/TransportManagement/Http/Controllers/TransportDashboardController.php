<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Enums\MaintenanceStatus;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Enums\TripStatus;
use App\Modules\School\TransportManagement\Enums\VehicleStatus;
use App\Modules\School\TransportManagement\Models\DriverProfile;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Models\TransportRoute;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Models\TransportTrip;
use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Modules\School\TransportManagement\Models\VehicleFuelLog;
use App\Modules\School\TransportManagement\Models\VehicleMaintenance;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TransportDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $vehicleStats = [
            'total'          => Vehicle::count(),
            'active'         => Vehicle::where('status', VehicleStatus::ACTIVE)->count(),
            'maintenance'    => Vehicle::where('status', VehicleStatus::MAINTENANCE)->count(),
            'out_of_service' => Vehicle::where('status', VehicleStatus::OUT_OF_SERVICE)->count(),
            'inactive'       => Vehicle::where('status', VehicleStatus::INACTIVE)->count(),
        ];

        $driverStats = [
            'total'  => DriverProfile::count(),
            'active' => DriverProfile::where('is_active', true)->count(),
        ];

        $scheduleStats = [
            'total'  => TransportSchedule::count(),
            'active' => TransportSchedule::where('is_active', true)->count(),
        ];

        $tripStats = [
            'today'           => TransportTrip::whereDate('date', today())->count(),
            'in_progress'     => TransportTrip::where('status', TripStatus::IN_PROGRESS)->count(),
            'completed'       => TransportTrip::where('status', TripStatus::COMPLETED)->count(),
            'completed_today' => TransportTrip::whereDate('date', today())
                ->where('status', TripStatus::COMPLETED)->count(),
        ];

        $routeCount = TransportRoute::count();

        $enrollmentCount = TransportEnrollment::count();

        $enrollmentStats = [
            'confirmed' => TransportEnrollment::where('status', TransportEnrollmentStatus::CONFIRMED)->count(),
            'pending'   => TransportEnrollment::where('status', TransportEnrollmentStatus::PENDING)->count(),
            'cancelled' => TransportEnrollment::where('status', TransportEnrollmentStatus::CANCELLED)->count(),
        ];

        $openMaintenanceCount = VehicleMaintenance::whereIn('status', [
            MaintenanceStatus::SCHEDULED->value,
            MaintenanceStatus::IN_PROGRESS->value,
        ])->count();

        $fuelThisMonth = (float) VehicleFuelLog::whereMonth('fueled_at', now()->month)
            ->whereYear('fueled_at', now()->year)
            ->sum('total_cost');

        // Top 4 routes ranked by total enrollments (excluding soft-deleted)
        $topRoutes = DB::table('transport_routes as r')
            ->select('r.id', 'r.name', 'r.code', 'r.start_location', 'r.end_location')
            ->selectRaw('COUNT(DISTINCT te.id) as enrollment_count')
            ->leftJoin('transport_schedules as ts', 'ts.transport_route_id', '=', 'r.id')
            ->leftJoin('transport_enrollments as te', function ($join) {
                $join->on('te.transport_schedule_id', '=', 'ts.id')
                     ->whereNull('te.deleted_at');
            })
            ->where('r.school_id', tenant('id'))
            ->whereNull('r.deleted_at')
            ->groupBy('r.id', 'r.name', 'r.code', 'r.start_location', 'r.end_location')
            ->orderByDesc('enrollment_count')
            ->limit(4)
            ->get();

        $recentTrips = TransportTrip::with([
            'schedule:id,transport_route_id,term_id,vehicle_id',
            'schedule.transportRoute:id,name',
            'schedule.term:id,name',
            'schedule.vehicle:id,name',
        ])
            ->latest('date')
            ->limit(8)
            ->get(['id', 'uuid', 'date', 'status', 'schedule_type', 'transport_schedule_id']);

        return Inertia::render('school/modules/transport-management/Dashboard', [
            'vehicleStats'         => $vehicleStats,
            'driverStats'          => $driverStats,
            'scheduleStats'        => $scheduleStats,
            'tripStats'            => $tripStats,
            'routeCount'           => $routeCount,
            'enrollmentCount'      => $enrollmentCount,
            'enrollmentStats'      => $enrollmentStats,
            'openMaintenanceCount' => $openMaintenanceCount,
            'fuelThisMonth'        => $fuelThisMonth,
            'topRoutes'            => $topRoutes,
            'recentTrips'          => $recentTrips,
        ]);
    }
}
