<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\SessionManagement\Models\AcademicSession;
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

    /** Classes assigned to this teacher (as class teacher or assistant) */
    public function myClasses(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $classes = AcademicClass::where(function ($q) use ($user) {
            $q->where('teacher_id', $user->id)
              ->orWhere('assistant_teacher_id', $user->id);
        })
            ->withCount(['students' => fn ($q) => $q->where('is_active', true)])
            ->withCount(['subjectAllocations as subjects_count'])
            ->get()
            ->map(fn ($c) => [
                'uuid'             => $c->uuid,
                'name'             => $c->name,
                'student_count'    => $c->students_count,
                'subject_count'    => $c->subjects_count,
                'is_class_teacher' => (int) $c->teacher_id === (int) $user->id,
            ])
            ->values();

        return response()->json($classes);
    }

    /** Today's attendance across all classes the teacher manages */
    public function attendanceToday(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $classIds = AcademicClass::where(function ($q) use ($user) {
            $q->where('teacher_id', $user->id)
              ->orWhere('assistant_teacher_id', $user->id);
        })->pluck('id');

        $today  = now()->toDateString();
        $counts = Attendance::whereDate('date', $today)
            ->where('contextable_type', AcademicClass::class)
            ->whereIn('contextable_id', $classIds)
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

    /** 7-day attendance trend across all classes the teacher manages */
    public function attendanceTrend(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $classIds = AcademicClass::where(function ($q) use ($user) {
            $q->where('teacher_id', $user->id)
              ->orWhere('assistant_teacher_id', $user->id);
        })->pluck('id');

        $data = collect(range(6, 0))->map(function (int $i) use ($classIds) {
            $date   = now()->subDays($i)->toDateString();
            $counts = Attendance::whereDate('date', $date)
                ->where('contextable_type', AcademicClass::class)
                ->whereIn('contextable_id', $classIds)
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

    /** Quick-access links for the teacher portal — filtered by role */
    public function accessLinks(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $isClassRole = $user->hasAnyRole(['class-teacher', 'assistant-class-teacher', 'division-head']);
        $isTeachRole = $user->hasAnyRole(['class-teacher', 'assistant-class-teacher', 'division-head', 'subject-teacher', 'subject-head', 'hod']);
        $isLibrarian = $user->hasRole('librarian');
        $isCounselor = $user->hasRole('counselor');

        // Everyone in the teacher portal
        $links = [
            ['title' => 'My Profile',            'href' => '/settings/profile',    'icon' => 'UserCircle'   ],
            ['title' => 'Appearance',            'href' => '/settings/appearance', 'icon' => 'Palette'      ],
            ['title' => 'Admission Application', 'href' => '/admissions/apply',    'icon' => 'ClipboardList'],
            ['title' => 'Track Admission',       'href' => '/admissions/track',    'icon' => 'FileSearch'   ],
            ['title' => 'Track Submission',      'href' => '/submissions/track',   'icon' => 'ListChecks'   ],
        ];

        // Class management roles: class/assistant class teacher, division head
        if ($isClassRole) {
            $links[] = ['title' => 'Acad. Classes', 'href' => '/class-management/academic-classes', 'icon' => 'GraduationCap'];
            $links[] = ['title' => 'Attendance',    'href' => '/attendance-management/dashboard',   'icon' => 'CalendarCheck'];
            $links[] = ['title' => 'Card Reader',   'href' => '/attendance-management/scanner',     'icon' => 'CreditCard'   ];
        }

        // Academic subject roles: all teaching roles
        if ($isTeachRole) {
            $links[] = ['title' => 'Subjects',     'href' => '/subject-management/subjects',  'icon' => 'BookOpen'    ];
        }

        // Textbooks — teaching roles and librarians
        if ($isTeachRole || $isLibrarian) {
            $links[] = ['title' => 'Textbooks', 'href' => '/subject-management/textbooks', 'icon' => 'Library'];
        }

        // Timetable, grading — teaching roles
        if ($isTeachRole) {
            $links[] = ['title' => 'My Timetable',    'href' => '/timetable-management/staff',        'icon' => 'CalendarDays' ];
            $links[] = ['title' => 'Grading Systems', 'href' => '/result-management/grading-systems', 'icon' => 'ClipboardCheck'];
        }

        // Student traits — teaching roles and counselors
        if ($isTeachRole || $isCounselor) {
            $links[] = ['title' => 'Student Traits', 'href' => '/result-management/student-traits', 'icon' => 'ListChecks'];
        }

        return response()->json($links);
    }
}
