<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Teacher;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TeacherAttendanceSummaryWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $classIds = SubjectAllocation::where('teacher_id', $user->id)
            ->pluck('academic_class_id')
            ->unique()
            ->values();

        $today = Carbon::today();

        if ($classIds->isEmpty()) {
            return response()->json(['date' => $today->toDateString(), 'classes' => []]);
        }

        $classes = AcademicClass::whereIn('id', $classIds)->get(['id', 'name']);

        $summaries = $classes->map(function ($cls) use ($today) {
            $studentIds = AcademicStudent::where('academic_class_id', $cls->id)->pluck('id');

            $rows = Attendance::whereDate('date', $today)
                ->where('attendable_type', MorphAlias::AcademicStudent->value)
                ->whereIn('attendable_id', $studentIds)
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            $present = (int) ($rows[AttendanceStatus::PRESENT->value]?->count ?? 0);
            $absent  = (int) ($rows[AttendanceStatus::ABSENT->value]?->count  ?? 0);
            $total   = $present + $absent;

            return [
                'class'   => $cls->name,
                'present' => $present,
                'absent'  => $absent,
                'total'   => $total,
                'rate'    => $total > 0 ? round(($present / $total) * 100, 1) : null,
            ];
        })->values();

        return response()->json([
            'date'    => $today->toDateString(),
            'classes' => $summaries,
        ]);
    }
}
