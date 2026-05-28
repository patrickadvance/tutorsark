<?php

namespace App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules;

use App\Enums\MorphAlias;
use App\Modules\School\AttendanceManagement\Http\Controllers\BaseAttendanceController;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TripStatus;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Http\Requests\StoreTransportTripAttendanceRequest;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Models\TransportTrip;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TransportTripAttendanceController extends BaseAttendanceController
{
    /**
     * Show the attendance roster for a trip.
     * Lists all confirmed enrollments whose schedule_type matches the trip's type
     * (or is round_trip, which covers both directions).
     */
    public function index(TransportSchedule $transport_schedule, TransportTrip $transport_trip): Response
    {
        $this->authorize('markAttendance', $transport_trip);

        $transport_schedule->load([
            'term:id,uuid,name',
            'transportRoute:id,name,code',
            'vehicle:id,uuid,name,plate_number',
            'driver:id,name',
        ]);

        $transport_trip->load(['reliefDriver:id,name', 'reliefVehicle:id,uuid,name,plate_number']);

        // Enrollments eligible for this trip's direction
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
                'id'   => $e->id,
                'uuid' => $e->uuid,
                'name' => $e->user?->name ?? '—',
                'email' => $e->user?->email,
                'avatar' => $e->user?->avatar,
                'schedule_type' => $e->schedule_type instanceof ScheduleType
                    ? $e->schedule_type->value
                    : $e->schedule_type,
            ]);

        // Existing attendance rows for this trip
        $rows = Attendance::where('contextable_type', MorphAlias::TransportTrip->value)
            ->where('contextable_id', $transport_trip->id)
            ->get();

        $recordMap = $this->buildRecordMap($rows);
        $isSaved   = $rows->isNotEmpty();

        return Inertia::render('school/modules/transport-management/transport-schedules/trips/Attendance', [
            'schedule'     => $transport_schedule,
            'trip'         => $transport_trip,
            'enrollments'  => $enrollments,
            'recordMap'    => $recordMap,
            'isSaved'      => $isSaved,
            'scheduleTypes' => ScheduleType::options(),
        ]);
    }

    /**
     * Bulk upsert attendance records for the trip.
     */
    public function store(StoreTransportTripAttendanceRequest $request, TransportSchedule $transport_schedule, TransportTrip $transport_trip): RedirectResponse
    {
        $this->authorize('markAttendance', $transport_trip);

        $tripType = $transport_trip->schedule_type instanceof ScheduleType
            ? $transport_trip->schedule_type
            : ScheduleType::from($transport_trip->schedule_type);

        $tripStatus = $transport_trip->status instanceof TripStatus
            ? $transport_trip->status
            : TripStatus::from($transport_trip->status);

        // Boarding: pickup → only in_progress; dropoff → only scheduled (pre-departure)
        $canBoard = ($tripType === ScheduleType::PICKUP  && $tripStatus === TripStatus::IN_PROGRESS)
                 || ($tripType === ScheduleType::DROPOFF && $tripStatus === TripStatus::SCHEDULED);

        // Alighting: only while in_progress (both types)
        $canAlight = $tripStatus === TripStatus::IN_PROGRESS;

        // Already-locked records pass through regardless — only reject NEW values
        $existingRows = Attendance::where('contextable_type', MorphAlias::TransportTrip->value)
            ->where('contextable_id', $transport_trip->id)
            ->get()
            ->keyBy('attendable_id');

        foreach ($request->validated()['records'] as $record) {
            $existing = $existingRows->get($record['attendable_id']);

            if (!empty($record['check_in']) && empty($existing?->check_in) && !$canBoard) {
                return back()->withErrors(['status' => 'Boarding is not allowed at this stage of the trip.']);
            }

            if (!empty($record['check_out']) && empty($existing?->check_out) && !$canAlight) {
                return back()->withErrors(['status' => 'Alighting is not allowed at this stage of the trip.']);
            }
        }

        $this->upsertAttendanceRecords(
            $request->validated()['records'],
            MorphAlias::TransportEnrollment->value,
            MorphAlias::TransportTrip->value,
            $transport_trip->id,
            $transport_trip->date->toDateString(),
        );

        // Update cached attendance counts — status is managed separately by the driver.
        $counts = Attendance::where('contextable_type', MorphAlias::TransportTrip->value)
            ->where('contextable_id', $transport_trip->id)
            ->selectRaw("
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as boarded,
                SUM(CASE WHEN status = 'absent'  THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'present' AND check_out IS NOT NULL THEN 1 ELSE 0 END) as delivered
            ")
            ->first();

        $transport_trip->update([
            'total_boarded'   => (int) ($counts->boarded   ?? 0),
            'total_absent'    => (int) ($counts->absent    ?? 0),
            'total_delivered' => (int) ($counts->delivered ?? 0),
        ]);

        return back()->with('success', 'Attendance saved successfully.');
    }
}
