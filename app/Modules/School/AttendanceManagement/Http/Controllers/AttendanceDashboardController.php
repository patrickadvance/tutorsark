<?php

namespace App\Modules\School\AttendanceManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceDashboardController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Attendance::class);

        $date         = $request->input('date', now()->toDateString());
        $statusFilter = $request->input('status', 'present');

        // Validate inputs to prevent injection
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now()->toDateString();
        }
        $validStatuses = ['present', 'absent'];
        if (! in_array($statusFilter, $validStatuses, true)) {
            $statusFilter = 'present';
        }

        // ── Class-side params ─────────────────────────────────────────────────
        $classSearch   = mb_substr((string) $request->input('class_search', ''), 0, 100);
        $selectedClass = $request->input('selected_class');
        $studentSearch = mb_substr((string) $request->input('student_search', ''), 0, 100);

        // ── Department-side params ────────────────────────────────────────────
        $deptSearch   = mb_substr((string) $request->input('dept_search', ''), 0, 100);
        $selectedDept = $request->input('selected_dept');
        $staffSearch  = mb_substr((string) $request->input('staff_search', ''), 0, 100);

        // ── Stats ─────────────────────────────────────────────────────────────
        $totalMarked  = Attendance::whereDate('date', $date)->count();
        $totalPresent = Attendance::whereDate('date', $date)->where('status', 'present')->count();
        $totalAbsent  = Attendance::whereDate('date', $date)->where('status', 'absent')->count();
        $totalLate    = Attendance::whereDate('date', $date)->where('is_late', true)->count();
        $totalExcused = Attendance::whereDate('date', $date)->where('is_excused', true)->count();

        // ── Classes panel ─────────────────────────────────────────────────────
        $markedClassIds = Attendance::whereDate('date', $date)
            ->where('contextable_type', MorphAlias::AcademicClass->value)
            ->pluck('contextable_id')
            ->unique();

        $studentCounts = AcademicStudent::select('academic_class_id', DB::raw('count(*) as total'))
            ->where('status', EnrollmentStatus::ENROLLED)
            ->groupBy('academic_class_id')
            ->pluck('total', 'academic_class_id');

        $classesQuery = AcademicClass::with(['session', 'arm.schoolClass'])
            ->whereHas('session')
            ->orderBy('name');
        if ($classSearch !== '') {
            $classesQuery->where('name', 'like', '%' . $classSearch . '%');
        }
        $paginatedClasses = $classesQuery
            ->paginate(10, ['*'], 'classes_page')
            ->through(fn (AcademicClass $cls) => [
                'uuid'         => $cls->uuid,
                'name'         => $cls->name,
                'session_name' => $cls->session?->name ?? '—',
                'member_count' => (int) ($studentCounts[$cls->id] ?? 0),
                'marked_today' => $markedClassIds->contains($cls->id),
            ]);

        // ── Departments panel ─────────────────────────────────────────────────
        $markedDeptIds = Attendance::whereDate('date', $date)
            ->where('contextable_type', MorphAlias::Department->value)
            ->pluck('contextable_id')
            ->unique();

        $staffCounts = StaffProfile::active()
            ->whereNotNull('primary_department_id')
            ->select('primary_department_id', DB::raw('count(*) as total'))
            ->groupBy('primary_department_id')
            ->pluck('total', 'primary_department_id');

        $deptsQuery = Department::orderBy('name');
        if ($deptSearch !== '') {
            $deptsQuery->where('name', 'like', '%' . $deptSearch . '%');
        }
        $paginatedDepartments = $deptsQuery
            ->paginate(10, ['*'], 'depts_page')
            ->through(fn (Department $dept) => [
                'uuid'         => $dept->uuid,
                'name'         => $dept->name,
                'member_count' => (int) ($staffCounts[$dept->id] ?? 0),
                'marked_today' => $markedDeptIds->contains($dept->id),
            ]);

        // ── Right-panel records ───────────────────────────────────────────────
        $classModel = $selectedClass ? AcademicClass::where('uuid', $selectedClass)->first() : null;
        $deptModel  = $selectedDept  ? Department::where('uuid', $selectedDept)->first()      : null;

        [$contextModel, $contextType, $attendableType, $nameSearch] = match (true) {
            $classModel !== null => [$classModel, MorphAlias::AcademicClass->value,  MorphAlias::AcademicStudent->value, $studentSearch],
            $deptModel  !== null => [$deptModel,  MorphAlias::Department->value,      MorphAlias::StaffProfile->value,   $staffSearch],
            default              => [null, null, null, ''],
        };

        return Inertia::render('school/modules/attendance-management/Dashboard', [
            'selectedDate'   => $date,
            'selectedStatus' => $statusFilter,
            // class-side
            'classSearch'       => $classSearch,
            'selectedClass'     => $selectedClass,
            'studentSearch'     => $studentSearch,
            'selectedClassData' => $classModel ? ['uuid' => $classModel->uuid, 'name' => $classModel->name] : null,
            // dept-side
            'deptSearch'        => $deptSearch,
            'selectedDept'      => $selectedDept,
            'staffSearch'       => $staffSearch,
            'selectedDeptData'  => $deptModel  ? ['uuid' => $deptModel->uuid,  'name' => $deptModel->name]  : null,
            // data
            'stats' => [
                'total_staff'    => StaffProfile::active()->count(),
                'total_students' => (int) $studentCounts->sum(),
                'total'          => StaffProfile::active()->count() + (int) $studentCounts->sum(),
                'total_marked'   => $totalMarked,
                'present'        => $totalPresent,
                'absent'         => $totalAbsent,
                'late'           => $totalLate,
                'excused'        => $totalExcused,
            ],
            'classCards'      => $paginatedClasses,
            'departmentCards' => $paginatedDepartments,
            'filteredRecords' => $this->filteredRecords($date, $statusFilter, $contextModel, $contextType, $attendableType, $nameSearch),
        ]);
    }

    private function filteredRecords(
        string $date,
        string $status,
        mixed $contextModel,
        ?string $contextType,
        ?string $attendableType,
        string $nameSearch,
    ) {
        if (! $contextModel) {
            return Attendance::whereRaw('1 = 0')->paginate(15, ['*'], 'records_page');
        }

        $query = Attendance::whereDate('date', $date)
            ->where('contextable_type', $contextType)
            ->where('contextable_id', $contextModel->id)
            ->with(['attendable.user'])
            ->orderBy('id');

        // Filter by the two valid statuses
        match ($status) {
            'absent' => $query->where('status', 'absent'),
            default  => $query->where('status', 'present'),
        };

        if ($nameSearch !== '') {
            $query->whereHasMorph(
                'attendable',
                [$attendableType],
                fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', '%' . $nameSearch . '%')),
            );
        }

        return $query
            ->paginate(15, ['*'], 'records_page')
            ->through(fn ($r) => [
                'name'         => $r->attendable?->user?->name ?? '—',
                'context_name' => $contextModel->name,
                'context_uuid' => $contextModel->uuid,
                'check_in'     => $r->check_in?->format('H:i'),
                'remarks'      => $r->remarks,
            ]);
    }
}
