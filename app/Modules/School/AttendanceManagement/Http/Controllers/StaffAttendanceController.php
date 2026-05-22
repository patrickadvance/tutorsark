<?php

namespace App\Modules\School\AttendanceManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Http\Requests\StoreStaffAttendanceRequest;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StaffAttendanceController extends BaseAttendanceController
{

    /**
     * Attendance sheet for all active staff in a department, with a date picker.
     */
    public function index(Request $request, Department $department): Response
    {
        $this->authorize('viewAny', Attendance::class);

        $date = $this->resolveDate($request);

        // Active staff profiles belonging to this department
        $staff = StaffProfile::whereHas(
                'user',
                fn ($q) => $q->whereHas('departments', fn ($dq) => $dq->where('departments.id', $department->id))
            )
            ->active()
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (StaffProfile $s) => [
                'id'   => $s->id,
                'uuid' => $s->uuid,
                'name' => $s->user?->name ?? '—',
            ]);

        // Existing attendance rows for this date + department
        $rows = Attendance::where('contextable_type', MorphAlias::Department->value)
            ->where('contextable_id', $department->id)
            ->whereDate('date', $date)
            ->get();

        $recordMap = $this->buildRecordMap($rows);

        $takenDates = Attendance::where('contextable_type', MorphAlias::Department->value)
            ->where('contextable_id', $department->id)
            ->distinct()
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->toArray();

        $dayStatus = $this->calendarDay->getDayStatus($date, 'staff');
        $lateAfter = $this->calendarDay->lateAfterTime('staff');

        return Inertia::render('school/modules/attendance-management/departments/Attendance', [
            'department'   => [
                'uuid' => $department->uuid,
                'name' => $department->name,
            ],
            'staff'        => $staff,
            'isSaved'      => $rows->isNotEmpty(),
            'recordMap'    => $recordMap,
            'takenDates'   => $takenDates,
            'selectedDate' => $date,
            'dayStatus'    => $dayStatus,
            'lateAfter'    => $lateAfter,
        ]);
    }

    /**
     * Save (upsert) attendance for the department's staff on a specific date.
     */
    public function store(StoreStaffAttendanceRequest $request, Department $department): RedirectResponse
    {
        $data = $request->validated();

        if ($redirect = $this->blockNonSchoolDay($data['date'], 'staff')) {
            return $redirect;
        }

        $this->upsertAttendanceRecords(
            $data['records'],
            MorphAlias::StaffProfile->value,
            MorphAlias::Department->value,
            $department->id,
            $data['date'],
        );

        return back()->with('success', 'Attendance saved successfully.');
    }

    /**
     * Attendance summary per staff member for a department.
     */
    public function summary(Request $request, Department $department): Response
    {
        $this->authorize('viewAny', Attendance::class);

        // Optional date range filter
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        // Terms from the most recent session, for quick-select in the UI
        /** @var AcademicSession|null $latestSession */
        $latestSession = AcademicSession::orderByDesc('year')->orderByDesc('id')->first();
        $terms = $latestSession
            ? $latestSession->terms()->orderBy('position')->get()
                ->map(fn (Term $t) => [
                    'uuid'       => $t->uuid,
                    'name'       => $t->name,
                    'start_date' => $t->start_date->toDateString(),
                    'end_date'   => $t->end_date->toDateString(),
                ])
            : [];

        $baseQuery = fn () => Attendance::where('contextable_type', MorphAlias::Department->value)
            ->where('contextable_id', $department->id)
            ->when($dateFrom, fn ($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('date', '<=', $dateTo));

        $totalSessions = $baseQuery()->distinct('date')->count('date');

        $staffProfiles = StaffProfile::whereHas(
                'user',
                fn ($q) => $q->whereHas('departments', fn ($dq) => $dq->where('departments.id', $department->id))
            )
            ->active()
            ->with(['user', 'user.profile'])
            ->orderBy('id')
            ->get();

        // Gender breakdown
        $maleCount   = $staffProfiles->filter(fn ($s) => strtolower($s->user?->profile?->gender ?? '') === 'male')->count();
        $femaleCount = $staffProfiles->filter(fn ($s) => strtolower($s->user?->profile?->gender ?? '') === 'female')->count();

        $counts = $baseQuery()
            ->select('attendable_id', 'status', 'is_late', 'is_excused', DB::raw('count(*) as total'))
            ->where('attendable_type', MorphAlias::StaffProfile->value)
            ->groupBy('attendable_id', 'status', 'is_late', 'is_excused')
            ->get()
            ->groupBy('attendable_id');

        $summary = $staffProfiles->map(function (StaffProfile $s) use ($counts, $totalSessions) {
            return array_merge(
                ['id' => $s->id, 'uuid' => $s->uuid, 'name' => $s->user?->name ?? '—'],
                $this->computeAttendeeMetrics($counts->get($s->id, collect()), $totalSessions),
            );
        });

        return Inertia::render('school/modules/attendance-management/departments/AttendanceSummary', [
            'department'    => [
                'uuid' => $department->uuid,
                'name' => $department->name,
            ],
            'summary'       => $summary,
            'totalSessions' => $totalSessions,
            'statuses'      => AttendanceStatus::options(),
            'terms'         => $terms,
            'maleCount'     => $maleCount,
            'femaleCount'   => $femaleCount,
            'dateFrom'      => $dateFrom,
            'dateTo'        => $dateTo,
        ]);
    }
}
