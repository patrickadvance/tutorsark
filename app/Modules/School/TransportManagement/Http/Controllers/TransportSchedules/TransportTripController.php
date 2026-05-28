<?php

namespace App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Actions\CreateTransportTrip;
use App\Modules\School\TransportManagement\Actions\UpdateTransportTrip;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TripStatus;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Http\Requests\StoreTransportTripRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateTransportTripRequest;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Models\DriverProfile;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Enums\MorphAlias;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\TransportManagement\Models\TransportTrip;
use App\Modules\School\TransportManagement\Permissions\TransportTripPermissions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TransportTripController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, TransportSchedule $transport_schedule): Response
    {
        $this->authorize('viewAny', TransportTrip::class);

        $transport_schedule->load([
            'academicSession:id,uuid,name',
            'term:id,uuid,name',
            'transportRoute:id,name,code',
            'vehicle:id,uuid,name,plate_number',
            'driver:id,name',
        ]);

        $query = TransportTrip::where('transport_schedule_id', $transport_schedule->id)
            ->with([
                'reliefDriver:id,name',
                'reliefVehicle:id,uuid,name,plate_number',
            ]);

        if ($request->filled('date')) {
            $query->whereDate('date', $request->string('date'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('schedule_type') && $request->input('schedule_type') !== 'all') {
            $query->where('schedule_type', $request->string('schedule_type'));
        }

        $trips = $query->orderByDesc('date')->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('school/modules/transport-management/transport-schedules/trips/Index', [
            'schedule'      => $transport_schedule,
            'trips'         => $trips,
            'scheduleTypes' => ScheduleType::tripOptions(),
            'tripStatuses'  => TripStatus::options(),
            'canCreate'     => $request->user()->can(TransportTripPermissions::CREATE_TRANSPORT_TRIPS->value),
            'canEdit'       => $request->user()->can(TransportTripPermissions::EDIT_TRANSPORT_TRIPS->value),
            'filters'       => $request->only(['date', 'status', 'schedule_type']),
        ]);
    }

    public function store(StoreTransportTripRequest $request, TransportSchedule $transport_schedule, CreateTransportTrip $action): RedirectResponse
    {
        $this->authorize('create', TransportTrip::class);

        try {
            $action->handle($transport_schedule, $request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['date' => 'A trip already exists for this schedule on this date with the same type.']);
        }

        return back()->with('success', 'Trip created successfully.');
    }

    public function show(Request $request, TransportSchedule $transport_schedule, TransportTrip $transport_trip): Response
    {
        $this->authorize('view', $transport_trip);

        $transport_schedule->load([
            'academicSession:id,uuid,name',
            'term:id,uuid,name',
            'transportRoute:id,name,code',
            'vehicle:id,uuid,name,plate_number',
            'driver:id,name',
        ]);

        $transport_trip->load([
            'reliefDriver:id,name',
            'reliefVehicle:id,uuid,name,plate_number',
            'createdBy:id,name',
        ]);

        // ── Attendance data (same logic as TransportTripAttendanceController) ──
        $tripType = $transport_trip->schedule_type instanceof ScheduleType
            ? $transport_trip->schedule_type->value
            : $transport_trip->schedule_type;

        $enrollments = TransportEnrollment::where('transport_schedule_id', $transport_schedule->id)
            ->whereNotIn('status', [TransportEnrollmentStatus::CANCELLED->value])
            ->where(function ($q) use ($tripType) {
                $q->where('schedule_type', $tripType)
                  ->orWhere('schedule_type', ScheduleType::ROUND_TRIP->value);
            })
            ->with(['user:id,name,email', 'user.profile:id,user_id,avatar'])
            ->orderBy('id')
            ->get()
            ->map(fn (TransportEnrollment $e) => [
                'id'            => $e->id,
                'uuid'          => $e->uuid,
                'name'          => $e->user?->name ?? '—',
                'email'         => $e->user?->email,
                'avatar'        => $e->user?->avatar,
                'schedule_type' => $e->schedule_type instanceof ScheduleType
                    ? $e->schedule_type->value
                    : $e->schedule_type,
            ]);

        $rows = Attendance::where('contextable_type', MorphAlias::TransportTrip->value)
            ->where('contextable_id', $transport_trip->id)
            ->get();

        // Build recordMap keyed by attendable_id (enrollment id)
        $recordMap = $rows->keyBy('attendable_id')->map(fn ($a) => [
            'status'     => $a->status,
            'is_excused' => (bool) $a->is_excused,
            'check_in'   => $a->check_in?->format('H:i'),
            'check_out'  => $a->check_out?->format('H:i'),
            'remarks'    => $a->remarks,
        ]);

        return Inertia::render('school/modules/transport-management/transport-schedules/trips/Show', [
            'schedule'          => $transport_schedule,
            'trip'              => $transport_trip,
            'enrollments'       => $enrollments,
            'recordMap'         => $recordMap,
            'isSaved'           => $rows->isNotEmpty(),
            'scheduleTypes'     => ScheduleType::options(),
            'tripEditTypes'     => ScheduleType::tripOptions(),
            'tripStatuses'      => TripStatus::options(),
            'drivers'           => $this->activeDrivers(),
            'vehicles'          => $this->activeVehicles(),
            'canEdit'           => $request->user()->can(TransportTripPermissions::EDIT_TRANSPORT_TRIPS->value),
            'canMarkAttendance' => $request->user()->can(TransportTripPermissions::MARK_TRIP_ATTENDANCE->value),
        ]);
    }

    public function update(UpdateTransportTripRequest $request, TransportSchedule $transport_schedule, TransportTrip $transport_trip, UpdateTransportTrip $action): RedirectResponse
    {
        $this->authorize('update', $transport_trip);

        $status = $transport_trip->status instanceof TripStatus
            ? $transport_trip->status
            : TripStatus::from($transport_trip->status);

        if (in_array($status, [TripStatus::COMPLETED, TripStatus::CANCELLED])) {
            return back()->withErrors(['status' => 'Completed or cancelled trips cannot be edited.']);
        }

        try {
            $action->handle($transport_trip, $request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['date' => 'A trip already exists for this schedule on this date with the same type.']);
        }

        return back()->with('success', 'Trip updated successfully.');
    }

    public function changeStatus(Request $request, TransportSchedule $transport_schedule, TransportTrip $transport_trip): RedirectResponse
    {
        $this->authorize('update', $transport_trip);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TripStatus::class)],
        ]);

        $newStatus     = TripStatus::from($validated['status']);
        $currentStatus = $transport_trip->status;

        // State machine: enforce valid transitions.
        $allowed = match ($currentStatus) {
            TripStatus::SCHEDULED   => [TripStatus::IN_PROGRESS, TripStatus::CANCELLED],
            TripStatus::IN_PROGRESS => [TripStatus::COMPLETED,   TripStatus::CANCELLED],
            default                 => [],
        };

        if (! in_array($newStatus, $allowed)) {
            return back()->withErrors([
                'status' => "Cannot change trip status from {$currentStatus->label()} to {$newStatus->label()}.",
            ]);
        }

        // Dropoff safety rule: attendance must be saved before the bus can depart.
        if (
            $newStatus === TripStatus::IN_PROGRESS
            && $transport_trip->schedule_type === ScheduleType::DROPOFF
            && ! Attendance::where('contextable_type', MorphAlias::TransportTrip->value)
                           ->where('contextable_id', $transport_trip->id)
                           ->exists()
        ) {
            return back()->withErrors([
                'status' => 'Attendance must be recorded before starting a dropoff trip.',
            ]);
        }

        // Completion safety rule: query fresh — do not rely on cached counters.
        if ($newStatus === TripStatus::COMPLETED) {
            $pending = Attendance::where('contextable_type', MorphAlias::TransportTrip->value)
                ->where('contextable_id', $transport_trip->id)
                ->where('status', 'present')
                ->whereNull('check_out')
                ->count();

            if ($pending > 0) {
                return back()->withErrors([
                    'status' => "Cannot complete trip: {$pending} boarded student(s) have not been checked out.",
                ]);
            }
        }

        $attributes = ['status' => $newStatus->value];

        // Stamp timestamps automatically on status transitions.
        if ($newStatus === TripStatus::IN_PROGRESS) {
            $attributes['departed_at'] = now()->toTimeString();
        } elseif ($newStatus === TripStatus::COMPLETED) {
            $attributes['arrived_at'] = now()->toTimeString();
        }

        $transport_trip->update($attributes);

        return back()->with('success', 'Trip status updated.');
    }

    public function destroy(TransportSchedule $transport_schedule, TransportTrip $transport_trip): RedirectResponse
    {
        $this->authorize('delete', $transport_trip);

        $transport_trip->delete();

        return redirect()->route('transport-management.transport-schedules.trips.index', $transport_schedule)
            ->with('success', 'Trip deleted.');
    }

    // ── Flat (schedule-independent) actions ──────────────────────────────────

    public function allTrips(Request $request): Response
    {
        $this->authorize('viewAny', TransportTrip::class);

        $query = TransportTrip::with([
            'schedule:id,uuid,transport_route_id,term_id,driver_id,vehicle_id',
            'schedule.transportRoute:id,name,code',
            'schedule.term:id,uuid,name',
            'schedule.driver:id,name',
            'schedule.vehicle:id,uuid,name,plate_number',
            'reliefDriver:id,name',
            'reliefVehicle:id,uuid,name,plate_number',
        ]);

        if ($request->filled('date')) {
            $query->whereDate('date', $request->string('date'));
        }
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('schedule_type') && $request->input('schedule_type') !== 'all') {
            $query->where('schedule_type', $request->string('schedule_type'));
        }

        $trips = $query->orderByDesc('date')->orderByDesc('id')->paginate(30)->withQueryString();

        return Inertia::render('school/modules/transport-management/trips/Index', [
            'trips'         => $trips,
            'scheduleTypes' => ScheduleType::tripOptions(),
            'tripStatuses'  => TripStatus::options(),
            'filters'       => $request->only(['date', 'status', 'schedule_type']),
        ]);
    }

    public function flatShow(Request $request, TransportTrip $transport_trip): Response
    {
        $this->authorize('view', $transport_trip);

        $transport_trip->load([
            'schedule.academicSession:id,uuid,name',
            'schedule.term:id,uuid,name',
            'schedule.transportRoute:id,name,code',
            'schedule.vehicle:id,uuid,name,plate_number',
            'schedule.driver:id,name',
            'reliefDriver:id,name',
            'reliefVehicle:id,uuid,name,plate_number',
            'createdBy:id,name',
        ]);

        $transport_schedule = $transport_trip->schedule;

        $tripType = $transport_trip->schedule_type instanceof ScheduleType
            ? $transport_trip->schedule_type->value
            : $transport_trip->schedule_type;

        $enrollments = TransportEnrollment::where('transport_schedule_id', $transport_schedule->id)
            ->whereNotIn('status', [TransportEnrollmentStatus::CANCELLED->value])
            ->where(function ($q) use ($tripType) {
                $q->where('schedule_type', $tripType)
                  ->orWhere('schedule_type', ScheduleType::ROUND_TRIP->value);
            })
            ->with(['user:id,name,email', 'user.profile:id,user_id,avatar'])
            ->orderBy('id')
            ->get()
            ->map(fn (TransportEnrollment $e) => [
                'id'            => $e->id,
                'uuid'          => $e->uuid,
                'name'          => $e->user?->name ?? '—',
                'email'         => $e->user?->email,
                'avatar'        => $e->user?->avatar,
                'schedule_type' => $e->schedule_type instanceof ScheduleType
                    ? $e->schedule_type->value
                    : $e->schedule_type,
            ]);

        $rows = Attendance::where('contextable_type', MorphAlias::TransportTrip->value)
            ->where('contextable_id', $transport_trip->id)
            ->get();

        $recordMap = $rows->keyBy('attendable_id')->map(fn ($a) => [
            'status'     => $a->status,
            'is_excused' => (bool) $a->is_excused,
            'check_in'   => $a->check_in?->format('H:i'),
            'check_out'  => $a->check_out?->format('H:i'),
            'remarks'    => $a->remarks,
        ]);

        return Inertia::render('school/modules/transport-management/transport-schedules/trips/Show', [
            'schedule'          => $transport_schedule,
            'trip'              => $transport_trip,
            'enrollments'       => $enrollments,
            'recordMap'         => $recordMap,
            'isSaved'           => $rows->isNotEmpty(),
            'scheduleTypes'     => ScheduleType::options(),
            'tripEditTypes'     => ScheduleType::tripOptions(),
            'tripStatuses'      => TripStatus::options(),
            'drivers'           => $this->activeDrivers(),
            'vehicles'          => $this->activeVehicles(),
            'canEdit'           => $request->user()->can(TransportTripPermissions::EDIT_TRANSPORT_TRIPS->value),
            'canMarkAttendance' => $request->user()->can(TransportTripPermissions::MARK_TRIP_ATTENDANCE->value),
        ]);
    }

    // ── Shared helpers ────────────────────────────────────────────────────────

    private function activeDrivers(): \Illuminate\Support\Collection
    {
        return DriverProfile::with('user:id,name')
            ->where('is_active', true)
            ->get()
            ->map(fn (DriverProfile $dp) => ['id' => $dp->user_id, 'name' => $dp->user?->name])
            ->filter(fn ($d) => $d['name'] !== null)
            ->values();
    }

    private function activeVehicles(): \Illuminate\Support\Collection
    {
        return Vehicle::where('is_active', true)
            ->select('id', 'name', 'plate_number')
            ->orderBy('name')
            ->get();
    }
}
