<?php

namespace App\Modules\School\AttendanceManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Http\Requests\StoreStaffAttendanceRequest;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StaffAttendanceController extends Controller
{
    use AuthorizesRequests;

    /**
     * Attendance sheet for all active staff in a department, with a date picker.
     */
    public function index(Request $request, Department $department): Response
    {
        $this->authorize('viewAny', Attendance::class);

        $date = $request->input('date', now()->toDateString());

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now()->toDateString();
        }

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
        $rows = Attendance::where('contextable_type', Department::class)
            ->where('contextable_id', $department->id)
            ->whereDate('date', $date)
            ->get();

        $recordMap = [];
        foreach ($rows as $r) {
            $recordMap[$r->attendable_id] = [
                'status'    => $r->status->value,
                'remarks'   => $r->remarks,
                'check_in'  => $r->check_in?->format('H:i'),
                'check_out' => $r->check_out?->format('H:i'),
            ];
        }

        $takenDates = Attendance::where('contextable_type', Department::class)
            ->where('contextable_id', $department->id)
            ->distinct()
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->toArray();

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
            'statuses'     => AttendanceStatus::options(),
        ]);
    }

    /**
     * Save (upsert) attendance for the department's staff on a specific date.
     */
    public function store(StoreStaffAttendanceRequest $request, Department $department): RedirectResponse
    {
        $data = $request->validated();

        // Pre-load all existing records in one query to avoid N+1
        $staffIds    = array_column($data['records'], 'attendable_id');
        $existingMap = Attendance::where([
            'school_id'        => tenant('id'),
            'attendable_type'  => StaffProfile::class,
            'contextable_type' => Department::class,
            'contextable_id'   => $department->id,
            'date'             => $data['date'],
        ])
        ->whereIn('attendable_id', $staffIds)
        ->get()
        ->keyBy('attendable_id');

        DB::transaction(function () use ($data, $department, $existingMap) {
            foreach ($data['records'] as $record) {
                $existing = $existingMap->get($record['attendable_id']);

                Attendance::updateOrCreate(
                    [
                        'school_id'        => tenant('id'),
                        'attendable_type'  => StaffProfile::class,
                        'attendable_id'    => $record['attendable_id'],
                        'contextable_type' => Department::class,
                        'contextable_id'   => $department->id,
                        'date'             => $data['date'],
                    ],
                    [
                        'status'      => $record['status'],
                        'remarks'     => $record['remarks'] ?? null,
                        'check_in'    => $existing?->check_in    ?? ($record['check_in']  ?? null),
                        'check_out'   => $existing?->check_out   ?? ($record['check_out'] ?? null),
                        'check_in_by' => $existing?->check_in
                            ? $existing->check_in_by
                            : (($record['check_in']  ?? null) ? Auth::id() : null),
                        'check_out_by' => $existing?->check_out
                            ? $existing->check_out_by
                            : (($record['check_out'] ?? null) ? Auth::id() : null),
                    ],
                );
            }
        });

        return back()->with('success', 'Attendance saved successfully.');
    }

    /**
     * QR check-in: mark a staff member present for today via a scanned QR code.
     */
    public function checkin(Request $request, StaffProfile $staff): \Illuminate\Http\JsonResponse
    {
        $this->authorize('create', Attendance::class);

        if ($staff->status !== StaffProfileStatus::ACTIVE) {
            return response()->json(['message' => 'Staff member is not currently active.'], 422);
        }

        $date = now()->toDateString();

        $staff->loadMissing(['user', 'primaryDepartment']);

        $contextId = $staff->primary_department_id;

        $attendance = Attendance::updateOrCreate(
            [
                'school_id'        => tenant('id'),
                'attendable_type'  => StaffProfile::class,
                'attendable_id'    => $staff->id,
                'contextable_type' => $contextId ? Department::class : null,
                'contextable_id'   => $contextId,
                'date'             => $date,
            ],
            [
                'status'      => AttendanceStatus::PRESENT,
                'check_in_by' => Auth::id(),
                'check_in'    => now()->format('H:i'),
            ],
        );

        return response()->json([
            'message'         => 'Checked in successfully.',
            'staff'           => $staff->user?->name,
            'department_name' => $staff->primaryDepartment?->name,
            'date'            => $date,
            'check_in'        => $attendance->check_in?->format('H:i'),
            'already_had'     => ! $attendance->wasRecentlyCreated,
        ]);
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

        $baseQuery = fn () => Attendance::where('contextable_type', Department::class)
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
            ->select('attendable_id', 'status', DB::raw('count(*) as total'))
            ->where('attendable_type', StaffProfile::class)
            ->groupBy('attendable_id', 'status')
            ->get()
            ->groupBy('attendable_id');

        $summary = $staffProfiles->map(function (StaffProfile $s) use ($counts, $totalSessions) {
            $staffCounts = $counts->get($s->id, collect());
            $byStatus    = $staffCounts->keyBy('status');

            $present = (int) ($byStatus->get('present')?->total ?? 0);
            $absent  = (int) ($byStatus->get('absent')?->total  ?? 0);
            $late    = (int) ($byStatus->get('late')?->total    ?? 0);
            $excused = (int) ($byStatus->get('excused')?->total ?? 0);
            $taken   = $present + $absent + $late + $excused;

            return [
                'id'             => $s->id,
                'uuid'           => $s->uuid,
                'name'           => $s->user?->name ?? '—',
                'present'        => $present,
                'absent'         => $absent,
                'late'           => $late,
                'excused'        => $excused,
                'total_taken'    => $taken,
                'total_sessions' => $totalSessions,
                'percentage'     => $totalSessions > 0
                    ? round(($present + $late) / $totalSessions * 100, 1)
                    : null,
            ];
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
