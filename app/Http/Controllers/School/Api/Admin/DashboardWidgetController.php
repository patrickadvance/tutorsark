<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\AdmissionManagement\Enums\ApplicationStatus;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\FeesManagement\Models\FeePayment;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\SubjectManagement\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardWidgetController extends Controller
{
    /** Resolve the authenticated User with correct type. */
    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    // ─── Existing widgets ──────────────────────────────────────────────────────

    /** School Overview — students, staff, classes, subjects */
    public function overview(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole(['school-admin', 'admin', 'division-head']),
            403
        );

        return response()->json([
            'students'  => AcademicStudent::where('is_active', true)->count(),
            'staff'     => StaffProfile::where('is_active', true)->count(),
            'classes'   => AcademicClass::count(),
            'subjects'  => Subject::count(),
            'guardians' => Guardian::count(),
            'users'     => tenant()->users()->count(),
        ]);
    }

    /** Admissions pipeline — counts per status */
    public function admissions(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole(['school-admin', 'admin']),
            403
        );

        $counts = AdmissionApplication::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'pending'   => (int) ($counts[ApplicationStatus::PENDING->value]   ?? 0),
            'in_review' => (int) ($counts[ApplicationStatus::IN_REVIEW->value] ?? 0),
            'approved'  => (int) ($counts[ApplicationStatus::APPROVED->value]  ?? 0),
            'rejected'  => (int) ($counts[ApplicationStatus::REJECTED->value]  ?? 0),
            'enrolled'  => (int) ($counts[ApplicationStatus::ENROLLED->value]  ?? 0),
        ]);
    }

    /** Fee invoices — counts per status */
    public function fees(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole(['school-admin', 'admin', 'bursar']),
            403
        );

        $counts = FeeInvoice::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'pending'   => (int) ($counts[FeeInvoiceStatus::PENDING->value]   ?? 0),
            'partial'   => (int) ($counts[FeeInvoiceStatus::PARTIAL->value]   ?? 0),
            'paid'      => (int) ($counts[FeeInvoiceStatus::PAID->value]      ?? 0),
            'cancelled' => (int) ($counts[FeeInvoiceStatus::CANCELLED->value] ?? 0),
        ]);
    }

    /** Today's attendance — counts per status */
    public function attendanceToday(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole([
                'school-admin', 'admin', 'division-head',
                'class-teacher', 'assistant-class-teacher',
            ]),
            403
        );

        $today  = now()->toDateString();
        $counts = Attendance::whereDate('date', $today)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'present' => (int) ($counts[AttendanceStatus::PRESENT->value] ?? 0),
            'absent'  => (int) ($counts[AttendanceStatus::ABSENT->value]  ?? 0),
            'late'    => (int) ($counts[AttendanceStatus::LATE->value]    ?? 0),
            'excused' => (int) ($counts[AttendanceStatus::EXCUSED->value] ?? 0),
            'date'    => $today,
        ]);
    }

    /** Most recent admission applications */
    public function recentApplications(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole(['school-admin', 'admin']),
            403
        );

        $applications = AdmissionApplication::latest()
            ->take(6)
            ->get(['uuid', 'first_name', 'last_name', 'status', 'created_at'])
            ->map(fn ($a) => [
                'uuid'       => $a->uuid,
                'name'       => $a->full_name,
                'status'     => $a->status->value,
                'created_at' => $a->created_at->diffForHumans(),
            ]);

        return response()->json($applications);
    }

    // ─── New widgets ───────────────────────────────────────────────────────────

    /** Active academic session + current term details */
    public function sessionInfo(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole(['school-admin', 'admin', 'division-head']),
            403
        );

        $session = AcademicSession::active()->with('terms')->first();
        $term    = $session?->currentTerm()->first();

        return response()->json([
            'session_name' => $session?->name,
            'session_year' => $session?->year,
            'session_code' => $session?->code,
            'term_name'    => $term?->name,
            'term_start'   => $term ? Carbon::parse($term->start_date)->format('d M Y') : null,
            'term_end'     => $term ? Carbon::parse($term->end_date)->format('d M Y') : null,
            'term_status'  => $term?->status?->value,
        ]);
    }

    /** Monthly fee collection totals — last 6 months */
    public function feeCollectionChart(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole(['school-admin', 'admin', 'bursar']),
            403
        );

        $data = collect(range(5, 0))->map(function (int $i) {
            $date  = now()->subMonths($i);
            $total = FeePayment::whereYear('payment_date', $date->year)
                ->whereMonth('payment_date', $date->month)
                ->sum('amount');

            return [
                'label' => $date->format('M Y'),
                'total' => (float) $total,
            ];
        });

        return response()->json($data);
    }

    /** Attendance counts for the last 7 days */
    public function attendanceTrend(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole([
                'school-admin', 'admin', 'division-head',
            ]),
            403
        );

        $data = collect(range(6, 0))->map(function (int $i) {
            $date   = now()->subDays($i)->toDateString();
            $counts = Attendance::whereDate('date', $date)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            return [
                'date'    => Carbon::parse($date)->format('D d'),
                'present' => (int) ($counts[AttendanceStatus::PRESENT->value] ?? 0),
                'absent'  => (int) ($counts[AttendanceStatus::ABSENT->value]  ?? 0),
                'late'    => (int) ($counts[AttendanceStatus::LATE->value]    ?? 0),
            ];
        });

        return response()->json($data);
    }

    /** Active student count per academic class (top 10) */
    public function enrollmentByClass(Request $request): JsonResponse
    {
        abort_unless(
            $this->user($request)->hasAnyRole(['school-admin', 'admin', 'division-head']),
            403
        );

        $classes = AcademicClass::withCount([
            'students' => fn ($q) => $q->where('is_active', true),
        ])
            ->get(['id', 'name'])
            ->sortByDesc('students_count')
            ->take(12)
            ->map(fn ($c) => [
                'class' => $c->name,
                'count' => $c->students_count,
            ])
            ->values();

        return response()->json($classes);
    }

    /** Role-scoped quick-access links for the admin dashboard */
    public function accessLinks(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $isAdmin   = $user->hasAnyRole(['school-admin', 'admin']);
        $isBursar  = $user->hasRole('bursar');
        $isDivHead = $user->hasRole('division-head');

        $links = [];

        // Visible to everyone in the admin portal
        $links[] = ['title' => 'My Profile',  'href' => '/settings/profile',    'icon' => 'UserCircle'];
        $links[] = ['title' => 'Appearance',  'href' => '/settings/appearance', 'icon' => 'Palette'   ];

        if ($isAdmin) {
            $links[] = ['title' => 'Students',     'href' => '/student-management/students',       'icon' => 'GraduationCap' ];
            $links[] = ['title' => 'Applications', 'href' => '/admission-management/applications', 'icon' => 'ClipboardList' ];
            $links[] = ['title' => 'Users',        'href' => '/user-management/users',             'icon' => 'Users'         ];
            $links[] = ['title' => 'Invitations',  'href' => '/user-management/user-invitations',  'icon' => 'MailPlus'      ];
            $links[] = ['title' => 'School Info',  'href' => '/system-settings/school-info',       'icon' => 'Building2'     ];
            $links[] = ['title' => 'Config',       'href' => '/system-settings/configurations',    'icon' => 'Settings'      ];
        }

        if ($isAdmin || $isBursar) {
            $links[] = ['title' => 'Fee Invoices', 'href' => '/fees-management/fee-invoices', 'icon' => 'FileCheck2'];
            $links[] = ['title' => 'Student Fees', 'href' => '/fees-management/student-fees', 'icon' => 'Receipt'   ];
        }

        if ($isAdmin || $isDivHead) {
            $links[] = ['title' => 'Acad. Classes',  'href' => '/class-management/academic-classes', 'icon' => 'BookOpenCheck'];
            $links[] = ['title' => 'Sessions',       'href' => '/session-management/sessions',       'icon' => 'CalendarRange'];
            $links[] = ['title' => 'Attendance',     'href' => '/attendance-management/dashboard',   'icon' => 'CalendarCheck'];
            $links[] = ['title' => 'Results',        'href' => '/result-management/grading-systems', 'icon' => 'ClipboardCheck'];
        }

        return response()->json($links);
    }
}
