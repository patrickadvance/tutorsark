<?php

namespace App\Modules\School\TransportManagement\Http\Controllers\Terms;

use App\Http\Controllers\Controller;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Models\DriverProfile;
use App\Modules\School\TransportManagement\Models\TransportRoute;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Permissions\TransportSchedulePermissions;
use App\Modules\School\TransportManagement\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransportScheduleController extends Controller
{
    public function __invoke(Request $request, Term $term): Response
    {
        Gate::authorize('viewAny', TransportSchedule::class);

        $term->load('session:id,uuid,name');

        $query = TransportSchedule::with([
                'transportRoute:id,name,code',
                'vehicle:id,name,plate_number',
                'driver:id,name,email',
                'prices',
            ])
            ->where('term_id', $term->id);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('transportRoute', fn ($r) =>
                    $r->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                )->orWhereHas('vehicle', fn ($v) =>
                    $v->where('name', 'like', "%{$search}%")
                )->orWhereHas('driver', fn ($u) =>
                    $u->where('name', 'like', "%{$search}%")
                );
            });
        }

        $schedules = $query->latest('id')->paginate(20)->withQueryString();

        $vehicles = Vehicle::where('is_active', true)
            ->select('id', 'uuid', 'name', 'plate_number', 'seat_capacity')
            ->orderBy('name')->get();

        $drivers = DriverProfile::with('user:id,name,email')
            ->where('is_active', true)
            ->get()
            ->map(fn (DriverProfile $dp) => [
                'id'            => $dp->user_id,
                'name'          => $dp->user?->name,
                'license_class' => $dp->license_class,
            ])
            ->filter(fn ($d) => $d['name'] !== null)
            ->values();

        $routes = TransportRoute::where('is_active', true)
            ->select('id', 'uuid', 'name', 'code', 'start_location', 'end_location')
            ->orderBy('name')->get();

        return Inertia::render('school/modules/transport-management/terms/transport-schedules/Index', [
            'term'          => [
                'id'      => $term->id,
                'uuid'    => $term->uuid,
                'name'    => $term->name,
                'session' => $term->session
                    ? ['id' => $term->session->id, 'uuid' => $term->session->uuid, 'name' => $term->session->name]
                    : null,
            ],
            'schedules'     => $schedules,
            'vehicles'      => $vehicles,
            'drivers'       => $drivers,
            'routes'        => $routes,
            'scheduleTypes' => ScheduleType::options(),
            'filters'       => $request->only(['search']),
            'canCreate'     => Gate::check(TransportSchedulePermissions::CREATE_TRANSPORT_SCHEDULES->value),
        ]);
    }
}
