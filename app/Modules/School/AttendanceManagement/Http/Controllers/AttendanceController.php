<?php

namespace App\Modules\School\AttendanceManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Http\Requests\StoreAttendanceRequest;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\IdCardManagement\Models\IdCard;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Enums\StudentStandingStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    use AuthorizesRequests;

    /**
     * Attendance sheet for a class, with a date picker.
     * Defaults to today when no date is given.
     */
    public function index(Request $request, AcademicClass $academicClass): Response
    {
        $this->authorize('viewAny', Attendance::class);

        $academicClass->load(['session', 'arm.schoolClass']);

        // Resolve the target date (default: today)
        $date = $request->input('date', now()->toDateString());

        // All enrolled students in this class
        $students = AcademicStudent::where('academic_class_id', $academicClass->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (AcademicStudent $s) => [
                'id'   => $s->id,
                'uuid' => $s->uuid,
                'name' => $s->user?->name ?? '—',
            ]);

        // Existing flat attendance rows for this date (one row per student)
        $rows = Attendance::where('contextable_type', AcademicClass::class)
            ->where('contextable_id', $academicClass->id)
            ->whereDate('date', $date)
            ->get();

        // Build a map of attendable_id → { status, remarks, check_in, check_out }
        $recordMap = [];
        foreach ($rows as $r) {
            $recordMap[$r->attendable_id] = [
                'status'    => $r->status->value,
                'remarks'   => $r->remarks,
                'check_in'  => $r->check_in?->format('H:i'),
                'check_out' => $r->check_out?->format('H:i'),
            ];
        }
        $isSaved = $rows->isNotEmpty();

        // All dates for which attendance already exists for this class
        $takenDates = Attendance::where('contextable_type', AcademicClass::class)
            ->where('contextable_id', $academicClass->id)
            ->distinct()
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->toArray();

        return Inertia::render('school/modules/attendance-management/academic-classes/Attendance', [
            'academicClass' => [
                'uuid'    => $academicClass->uuid,
                'name'    => $academicClass->name,
                'session' => $academicClass->session ? [
                    'uuid' => $academicClass->session->uuid,
                    'name' => $academicClass->session->name,
                ] : null,
            ],
            'students'     => $students,
            'isSaved'      => $isSaved,
            'recordMap'    => $recordMap,
            'takenDates'   => $takenDates,
            'selectedDate' => $date,
            'statuses'     => AttendanceStatus::options(),
        ]);
    }

    /**
     * Save (upsert) attendance for the given class on a specific date.
     */
    public function store(StoreAttendanceRequest $request, AcademicClass $academicClass): RedirectResponse
    {
        $data = $request->validated();

        foreach ($data['records'] as $record) {
            $existing = Attendance::where([
                'school_id'        => tenant('id'),
                'attendable_type'  => AcademicStudent::class,
                'attendable_id'    => $record['attendable_id'],
                'contextable_type' => AcademicClass::class,
                'contextable_id'   => $academicClass->id,
                'date'             => $data['date'],
            ])->first();

            Attendance::updateOrCreate(
                [
                    'school_id'        => tenant('id'),
                    'attendable_type'  => AcademicStudent::class,
                    'attendable_id'    => $record['attendable_id'],
                    'contextable_type' => AcademicClass::class,
                    'contextable_id'   => $academicClass->id,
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

        return back()->with('success', 'Attendance saved successfully.');
    }

    /**
     * QR check-in: mark a student present for today via a scanned QR code URL.
     * The URL is tenant-scoped (runs on the school subdomain), so school_id is
     * resolved automatically by BelongsToTenant.
     */
    public function checkin(Request $request, AcademicStudent $academicStudent): \Illuminate\Http\JsonResponse
    {
        $this->authorize('create', Attendance::class);

        // Student must be enrolled and belong to this tenant
        if ($academicStudent->status !== EnrollmentStatus::ENROLLED) {
            return response()->json(['message' => 'Student is not currently enrolled.'], 422);
        }

        $date = now()->toDateString();

        $academicStudent->loadMissing(['user', 'academicClass', 'studentProfile']);

        $studentProfile = $academicStudent->studentProfile;
        if ($studentProfile && $studentProfile->status !== StudentStandingStatus::ACTIVE) {
            $label = match ($studentProfile->status) {
                StudentStandingStatus::SUSPENDED => 'suspended',
                StudentStandingStatus::EXPELLED  => 'expelled',
                StudentStandingStatus::ON_LEAVE  => 'on leave',
                default                          => 'inactive',
            };
            return response()->json(['message' => "This student's account is {$label}."], 422);
        }

        $attendance = Attendance::updateOrCreate(
            [
                'school_id'        => tenant('id'),
                'attendable_type'  => AcademicStudent::class,
                'attendable_id'    => $academicStudent->id,
                'contextable_type' => AcademicClass::class,
                'contextable_id'   => $academicStudent->academic_class_id,
                'date'             => $date,
            ],
            [
                'status'      => AttendanceStatus::PRESENT,
                'check_in_by' => Auth::id(),
                'check_in'    => now()->format('H:i'),
            ],
        );

        return response()->json([
            'message'     => 'Checked in successfully.',
            'student'     => $academicStudent->user?->name,
            'class_name'  => $academicStudent->academicClass?->name,
            'date'        => $date,
            'check_in'    => $attendance->check_in?->format('H:i'),
            'already_had' => ! $attendance->wasRecentlyCreated,
        ]);
    }

    /**
     * Dedicated QR scanner page — scans any student across any class.
     */
    public function scanner(): Response
    {
        $this->authorize('create', Attendance::class);

        return Inertia::render('school/modules/attendance-management/Scanner');
    }

    /**
     * ID card QR check-in: looks up the card by its card_number value,
     * identifies the holder (staff or student), and marks attendance.
     */
    public function idCardCheckin(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('create', Attendance::class);

        $validated = $request->validate([
            'qr_code' => ['required', 'string'],
        ]);

        $idCard = IdCard::with(['identifiable.user', 'academicSession'])
            ->where('card_number', $validated['qr_code'])
            ->first();

        if (! $idCard) {
            return response()->json(['message' => 'ID card not recognised.'], 404);
        }

        if (! $idCard->is_active) {
            return response()->json(['message' => 'This ID card is not active.'], 422);
        }

        if ($idCard->academic_session_id && $idCard->academicSession?->status === TermStatus::COMPLETED) {
            return response()->json(['message' => 'This ID card\'s session has ended.'], 422);
        }

        $identifiable = $idCard->identifiable;
        $isStaff      = $idCard->identifiable_type === StaffProfile::class;
        $date         = now()->toDateString();

        if ($isStaff) {
            $identifiable->loadMissing(['user', 'primaryDepartment']);

            if ($identifiable->status !== StaffProfileStatus::ACTIVE) {
                return response()->json(['message' => 'Staff member is not currently active.'], 422);
            }

            $contextId  = $identifiable->primary_department_id;
            $attendance = Attendance::updateOrCreate(
                [
                    'school_id'        => tenant('id'),
                    'attendable_type'  => StaffProfile::class,
                    'attendable_id'    => $identifiable->id,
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
                'message'     => 'Checked in successfully.',
                'student'     => $identifiable->user?->name,
                'class_name'  => $identifiable->primaryDepartment?->name ?? '—',
                'date'        => $date,
                'check_in'    => $attendance->check_in?->format('H:i'),
                'already_had' => ! $attendance->wasRecentlyCreated,
                'type'        => 'staff',
            ]);
        }

        // Student
        $identifiable->loadMissing(['user', 'academicClass', 'studentProfile']);

        if ($identifiable->status !== EnrollmentStatus::ENROLLED) {
            return response()->json(['message' => 'Student is not currently enrolled.'], 422);
        }

        $studentProfile = $identifiable->studentProfile;
        if ($studentProfile && $studentProfile->status !== StudentStandingStatus::ACTIVE) {
            $label = match ($studentProfile->status) {
                StudentStandingStatus::SUSPENDED => 'suspended',
                StudentStandingStatus::EXPELLED  => 'expelled',
                StudentStandingStatus::ON_LEAVE  => 'on leave',
                default                          => 'inactive',
            };
            return response()->json(['message' => "This student's account is {$label}."], 422);
        }

        $attendance = Attendance::updateOrCreate(
            [
                'school_id'        => tenant('id'),
                'attendable_type'  => AcademicStudent::class,
                'attendable_id'    => $identifiable->id,
                'contextable_type' => AcademicClass::class,
                'contextable_id'   => $identifiable->academic_class_id,
                'date'             => $date,
            ],
            [
                'status'      => AttendanceStatus::PRESENT,
                'check_in_by' => Auth::id(),
                'check_in'    => now()->format('H:i'),
            ],
        );

        return response()->json([
            'message'     => 'Checked in successfully.',
            'student'     => $identifiable->user?->name,
            'class_name'  => $identifiable->academicClass?->name,
            'date'        => $date,
            'check_in'    => $attendance->check_in?->format('H:i'),
            'already_had' => ! $attendance->wasRecentlyCreated,
            'type'        => 'student',
        ]);
    }

    /**
     * Attendance summary per student for a class.
     */
    public function summary(Request $request, AcademicClass $academicClass): Response
    {
        $this->authorize('viewAny', Attendance::class);

        $academicClass->load(['session.terms', 'arm.schoolClass']);

        // Terms tied to this class's session, for quick-select in the UI
        $terms = $academicClass->session
            ? $academicClass->session->terms()->orderBy('position')->get()
                ->map(fn (Term $t) => [
                    'uuid'       => $t->uuid,
                    'name'       => $t->name,
                    'start_date' => $t->start_date->toDateString(),
                    'end_date'   => $t->end_date->toDateString(),
                ])
            : [];

        // Optional date range filter
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        $baseQuery = fn () => Attendance::where('contextable_type', AcademicClass::class)
            ->where('contextable_id', $academicClass->id)
            ->when($dateFrom, fn ($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('date', '<=', $dateTo));

        // Total unique session dates taken for this class
        $totalSessions = $baseQuery()->distinct('date')->count('date');

        // Enrolled students
        $students = AcademicStudent::where('academic_class_id', $academicClass->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->with(['user', 'user.profile'])
            ->orderBy('id')
            ->get();

        // Gender breakdown
        $maleCount   = $students->filter(fn ($s) => strtolower($s->user?->profile?->gender ?? '') === 'male')->count();
        $femaleCount = $students->filter(fn ($s) => strtolower($s->user?->profile?->gender ?? '') === 'female')->count();

        // Aggregate per-student counts
        $counts = $baseQuery()
            ->select('attendable_id', 'status', DB::raw('count(*) as total'))
            ->where('attendable_type', AcademicStudent::class)
            ->groupBy('attendable_id', 'status')
            ->get()
            ->groupBy('attendable_id');

        $summary = $students->map(function (AcademicStudent $s) use ($counts, $totalSessions) {
            $studentCounts = $counts->get($s->id, collect());
            $byStatus = $studentCounts->keyBy('status');

            $present  = (int) ($byStatus->get('present')?->total  ?? 0);
            $absent   = (int) ($byStatus->get('absent')?->total   ?? 0);
            $late     = (int) ($byStatus->get('late')?->total     ?? 0);
            $excused  = (int) ($byStatus->get('excused')?->total  ?? 0);
            $taken    = $present + $absent + $late + $excused;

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

        return Inertia::render('school/modules/attendance-management/academic-classes/AttendanceSummary', [
            'academicClass' => [
                'uuid'    => $academicClass->uuid,
                'name'    => $academicClass->name,
                'session' => $academicClass->session ? [
                    'uuid' => $academicClass->session->uuid,
                    'name' => $academicClass->session->name,
                ] : null,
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
