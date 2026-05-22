<?php

namespace App\Modules\School\AttendanceManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Http\Requests\StoreAttendanceRequest;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\IdCardManagement\Models\IdCard;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Enums\StudentStandingStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends BaseAttendanceController
{

    /**
     * Attendance sheet for a class, with a date picker.
     * Defaults to today when no date is given.
     */
    public function index(Request $request, AcademicClass $academicClass): Response
    {
        $this->authorize('viewAny', Attendance::class);

        $academicClass->load(['session', 'arm.schoolClass']);

        $date = $this->resolveDate($request);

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
        $rows = Attendance::where('contextable_type', MorphAlias::AcademicClass->value)
            ->where('contextable_id', $academicClass->id)
            ->whereDate('date', $date)
            ->get();

        $recordMap = $this->buildRecordMap($rows);
        $isSaved   = $rows->isNotEmpty();

        // All dates for which attendance already exists for this class
        $takenDates = Attendance::where('contextable_type', MorphAlias::AcademicClass->value)
            ->where('contextable_id', $academicClass->id)
            ->distinct()
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->toArray();

        $dayStatus = $this->calendarDay->getDayStatus($date, 'students');
        $lateAfter = $this->calendarDay->lateAfterTime('students');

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
            'dayStatus'    => $dayStatus,
            'lateAfter'    => $lateAfter,
        ]);
    }

    /**
     * Save (upsert) attendance for the given class on a specific date.
     */
    public function store(StoreAttendanceRequest $request, AcademicClass $academicClass): RedirectResponse
    {
        $data = $request->validated();

        if ($redirect = $this->blockNonSchoolDay($data['date'], 'students')) {
            return $redirect;
        }

        $this->upsertAttendanceRecords(
            $data['records'],
            MorphAlias::AcademicStudent->value,
            MorphAlias::AcademicClass->value,
            $academicClass->id,
            $data['date'],
        );

        return back()->with('success', 'Attendance saved successfully.');
    }

    /**
     * Dedicated QR scanner page — scans any student across any class.
     */
    public function scanner(): Response
    {
        $this->authorize('create', Attendance::class);

        return Inertia::render('school/modules/attendance-management/CardReader');
    }

    /**
     * Scanner check-in: accepts either a QR code (card_number) or an RFID UID,
     * looks up the matching ID card, and marks attendance for today.
     */
    public function checkin(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('create', Attendance::class);

        $validated = $request->validate([
            'qr_code'  => ['required_without:rfid_uid', 'nullable', 'string'],
            'rfid_uid' => ['required_without:qr_code',  'nullable', 'string'],
        ]);

        $idCard = IdCard::with(['identifiable.user', 'academicSession'])
            ->when(
                filled($validated['rfid_uid'] ?? null),
                fn ($q) => $q->where('rfid_uid', $validated['rfid_uid']),
                fn ($q) => $q->where('card_number', $validated['qr_code']),
            )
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

        return $this->markAttendanceForCard($idCard);
    }

    /**
     * Record attendance for the holder of an already-validated ID card.
     */
    private function markAttendanceForCard(IdCard $idCard): \Illuminate\Http\JsonResponse
    {
        $identifiable = $idCard->identifiable;
        $isStaff      = $identifiable instanceof StaffProfile;
        $date         = now()->toDateString();
        $attendeeType = $isStaff ? 'staff' : 'students';

        // Block check-in on holidays and non-school days
        $dayStatus = $this->calendarDay->getDayStatus($date, $attendeeType);
        if ($dayStatus['status'] === 'holiday') {
            $name = $dayStatus['event_title'] ? " ({$dayStatus['event_title']})" : '';
            return response()->json(['message' => "Today is a holiday{$name}. No attendance to record."], 422);
        }
        if ($dayStatus['status'] === 'weekend') {
            return response()->json(['message' => 'Today is not a school day. No attendance to record.'], 422);
        }

        // Determine PRESENT (on time vs. late) based on current check-in time
        $checkInTime = now()->format('H:i');
        $isLate      = $this->calendarDay->isLate($checkInTime, $attendeeType);
        $status      = AttendanceStatus::PRESENT;

        if ($isStaff) {
            $identifiable->loadMissing(['user', 'primaryDepartment']);

            if ($identifiable->status !== StaffProfileStatus::ACTIVE) {
                return response()->json(['message' => 'Staff member is not currently active.'], 422);
            }

            $contextId  = $identifiable->primary_department_id;
            $attendance = Attendance::updateOrCreate(
                [
                    'school_id'        => tenant('id'),
                    'attendable_type'  => MorphAlias::StaffProfile->value,
                    'attendable_id'    => $identifiable->id,
                    'contextable_type' => $contextId ? MorphAlias::Department->value : null,
                    'contextable_id'   => $contextId,
                    'date'             => $date,
                ],
                [
                    'status'      => $status,
                    'is_late'     => $isLate,
                    'check_in_by' => Auth::id(),
                    'check_in'    => $checkInTime,
                ],
            );

            return response()->json([
                'message'     => 'Checked in successfully.',
                'name'        => $identifiable->user?->name,
                'class_name'  => $identifiable->primaryDepartment?->name ?? '—',
                'date'        => $date,
                'check_in'    => $attendance->check_in?->format('H:i'),
                'status'      => $isLate ? 'late' : 'present',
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
                'attendable_type'  => MorphAlias::AcademicStudent->value,
                'attendable_id'    => $identifiable->id,
                'contextable_type' => MorphAlias::AcademicClass->value,
                'contextable_id'   => $identifiable->academic_class_id,
                'date'             => $date,
            ],
            [
                'status'      => $status,
                'is_late'     => $isLate,
                'check_in_by' => Auth::id(),
                'check_in'    => $checkInTime,
            ],
        );

        return response()->json([
            'message'     => 'Checked in successfully.',
            'name'        => $identifiable->user?->name,
            'class_name'  => $identifiable->academicClass?->name,
            'date'        => $date,
            'check_in'    => $attendance->check_in?->format('H:i'),
            'status'      => $isLate ? 'late' : 'present',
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

        $baseQuery = fn () => Attendance::where('contextable_type', MorphAlias::AcademicClass->value)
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
            ->select('attendable_id', 'status', 'is_late', 'is_excused', DB::raw('count(*) as total'))
            ->where('attendable_type', MorphAlias::AcademicStudent->value)
            ->groupBy('attendable_id', 'status', 'is_late', 'is_excused')
            ->get()
            ->groupBy('attendable_id');

        $summary = $students->map(function (AcademicStudent $s) use ($counts, $totalSessions) {
            return array_merge(
                ['id' => $s->id, 'uuid' => $s->uuid, 'name' => $s->user?->name ?? '—'],
                $this->computeAttendeeMetrics($counts->get($s->id, collect()), $totalSessions),
            );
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
