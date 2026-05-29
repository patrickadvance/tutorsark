<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Modules\School\FinanceManagement\Enums\InvoiceStatus;
use App\Modules\School\FinanceManagement\Models\InvoiceItem;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\TransportManagement\Actions\CreateTransportSchedule;
use App\Modules\School\TransportManagement\Actions\UpdateTransportSchedule;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Http\Requests\StoreTransportScheduleRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateTransportScheduleRequest;
use App\Modules\School\TransportManagement\Models\DriverProfile;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Models\TransportRoute;
use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Modules\School\TransportManagement\Permissions\TransportSchedulePermissions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TransportScheduleController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', TransportSchedule::class);

        $query = TransportSchedule::query()
            ->with([
                'academicSession:id,name',
                'term:id,name',
                'transportRoute:id,name,code',
                'vehicle:id,name,plate_number',
                'driver:id,name,email',
                'prices',
            ]);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');

            $query->where(function ($q) use ($search) {
                $q->whereHas('transportRoute', fn ($r) => $r->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('vehicle', fn ($v) => $v->where('name', 'like', "%{$search}%")
                        ->orWhere('plate_number', 'like', "%{$search}%"))
                    ->orWhereHas('driver', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('session_id') && $request->session_id !== 'all') {
            $query->where('academic_session_id', (int) $request->session_id);
        }

        if ($request->filled('term_id') && $request->term_id !== 'all') {
            $query->where('term_id', (int) $request->term_id);
        }

        $schedules = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Sessions with nested terms for cascading select
        $sessions = AcademicSession::with('terms:id,academic_session_id,name')
            ->select('id', 'name')
            ->latest('id')
            ->get();

        // Active vehicles
        $vehicles = Vehicle::where('is_active', true)
            ->select('id', 'uuid', 'name', 'plate_number', 'seat_capacity')
            ->orderBy('name')
            ->get();

        // Users who have an active driver profile
        $drivers = DriverProfile::with('user:id,name,email')
            ->where('is_active', true)
            ->get()
            ->map(fn (DriverProfile $dp) => [
                'id' => $dp->user_id,
                'name' => $dp->user?->name,
                'email' => $dp->user?->email,
                'license_class' => $dp->license_class,
            ])
            ->filter(fn ($d) => $d['name'] !== null)
            ->values();

        // Active transport routes
        $routes = TransportRoute::where('is_active', true)
            ->select('id', 'uuid', 'name', 'code', 'start_location', 'end_location')
            ->orderBy('name')
            ->get();

        return Inertia::render('school/modules/transport-management/transport-schedules/Index', [
            'schedules'     => $schedules,
            'scheduleTypes' => ScheduleType::options(),
            'sessions'      => $sessions,
            'vehicles'      => $vehicles,
            'drivers'       => $drivers,
            'routes'        => $routes,
            'filters'       => $request->only(['search', 'session_id', 'term_id']),
        ]);
    }

    public function show(TransportSchedule $transport_schedule): Response
    {
        $this->authorize('view', $transport_schedule);

        $transport_schedule->load([
            'academicSession:id,uuid,name',
            'term:id,uuid,name',
            'transportRoute:id,name,code,start_location,end_location',
            'vehicle:id,name,plate_number,seat_capacity',
            'driver:id,name,email',
            'prices',
        ]);

        $sessions = AcademicSession::with('terms:id,academic_session_id,name')
            ->select('id', 'name')
            ->latest('id')
            ->get();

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

        $enrolledCount = $transport_schedule->enrollments()
            ->whereNotIn('status', [TransportEnrollmentStatus::CANCELLED->value])
            ->count();

        return Inertia::render('school/modules/transport-management/transport-schedules/Show', [
            'schedule'      => $transport_schedule,
            'sessions'      => $sessions,
            'vehicles'      => $vehicles,
            'drivers'       => $drivers,
            'routes'        => $routes,
            'scheduleTypes'   => ScheduleType::options(),
            'enrolledCount'   => $enrolledCount,
            'capacity'        => $transport_schedule->vehicle?->seat_capacity ?? 0,
            'canDelete'       => Auth::user()?->can(TransportSchedulePermissions::DELETE_TRANSPORT_SCHEDULES->value),
            'hasEnrollments'  => $enrolledCount > 0,
        ]);
    }

    public function store(StoreTransportScheduleRequest $request, CreateTransportSchedule $action): RedirectResponse
    {
        $this->authorize('create', TransportSchedule::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Transport schedule created successfully.');
    }

    public function update(UpdateTransportScheduleRequest $request, TransportSchedule $transport_schedule, UpdateTransportSchedule $action): RedirectResponse
    {
        $this->authorize('update', $transport_schedule);

        $action->handle($transport_schedule, $request->validated());

        return redirect()->back()->with('success', 'Transport schedule updated successfully.');
    }

    public function destroy(TransportSchedule $transport_schedule): RedirectResponse
    {
        $this->authorize('delete', $transport_schedule);

        // Block deletion if any enrollment has a paid invoice
        $enrollmentIds = $transport_schedule->enrollments()->pluck('id');
        if ($enrollmentIds->isNotEmpty()) {
            $hasPaid = InvoiceItem::whereIn('itemable_id', $enrollmentIds)
                ->where('itemable_type', MorphAlias::TransportEnrollment->value)
                ->whereHas('invoice', fn ($q) => $q->where('status', InvoiceStatus::PAID->value))
                ->exists();

            if ($hasPaid) {
                return redirect()->back()->withErrors([
                    'delete' => 'This schedule cannot be deleted because it has enrollments with paid invoices.',
                ]);
            }
        }

        $transport_schedule->delete();

        return redirect()->back()->with('success', 'Transport schedule removed successfully.');
    }
}
