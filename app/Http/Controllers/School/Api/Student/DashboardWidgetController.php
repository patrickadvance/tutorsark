<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardWidgetController extends Controller
{
    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /** Active academic session + current term */
    public function sessionInfo(Request $request): JsonResponse
    {
        $session = AcademicSession::active()->first();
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

    /** Most recent published results for this student */
    public function myResults(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $academicStudent = AcademicStudent::where('user_id', $user->id)
            ->where('is_active', true)
            ->latest()
            ->first();

        if (! $academicStudent) {
            return response()->json([]);
        }

        $results = StudentResult::where('academic_student_id', $academicStudent->id)
            ->with('term')
            ->where('is_published', true)
            ->orderByDesc('created_at')
            ->take(5)
            ->get()
            ->map(fn ($r) => [
                'term'            => $r->term?->name,
                'average_score'   => (float) $r->average_score,
                'class_position'  => $r->class_position,
                'class_size'      => $r->class_size,
                'subjects_passed' => $r->subjects_passed,
                'total_subjects'  => $r->total_subjects,
            ]);

        return response()->json($results);
    }

    /** Overall attendance summary for this student */
    public function attendanceSummary(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $academicStudent = AcademicStudent::where('user_id', $user->id)
            ->where('is_active', true)
            ->latest()
            ->first();

        $counts = $academicStudent
            ? Attendance::where('attendable_type', AcademicStudent::class)
                ->where('attendable_id', $academicStudent->id)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();

        $todayCounts = $academicStudent
            ? Attendance::where('attendable_type', AcademicStudent::class)
                ->where('attendable_id', $academicStudent->id)
                ->whereDate('date', now()->toDateString())
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();

        return response()->json([
            'present'      => (int) ($counts[AttendanceStatus::PRESENT->value] ?? 0),
            'absent'       => (int) ($counts[AttendanceStatus::ABSENT->value]  ?? 0),
            'late'         => (int) ($counts[AttendanceStatus::LATE->value]    ?? 0),
            'excused'      => (int) ($counts[AttendanceStatus::EXCUSED->value] ?? 0),
            'today_status' => $todayCounts->keys()->first(),
        ]);
    }

    /** Quick-access links for the student portal */
    public function accessLinks(Request $request): JsonResponse
    {
        $links = [
            ['title' => 'My Profile',      'href' => '/settings/profile',                  'icon' => 'UserCircle'   ],
            ['title' => 'Appearance',      'href' => '/settings/appearance',               'icon' => 'Palette'      ],
            ['title' => 'Admission Application',           'href' => '/admissions/apply',                  'icon' => 'ClipboardList'],
            ['title' => 'Track Admission', 'href' => '/admissions/track',                  'icon' => 'FileSearch'   ],
            ['title' => 'Track Submission',      'href' => '/submissions/track',                 'icon' => 'ListChecks'   ],
            ['title' => 'Subjects',        'href' => '/subject-management/subjects',       'icon' => 'BookOpen'     ],
            ['title' => 'Textbooks',       'href' => '/subject-management/textbooks',      'icon' => 'Library'      ],
            ['title' => 'My Results',      'href' => '/result-management/grading-systems', 'icon' => 'ClipboardCheck'],
        ];

        return response()->json($links);
    }
}
