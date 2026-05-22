<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Guardian;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class WardAttendanceWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $wardUserIds = Guardian::where('guardian_id', $user->id)->pluck('student_id');

        if ($wardUserIds->isEmpty()) {
            return response()->json(['wards' => []]);
        }

        $students = AcademicStudent::whereIn('user_id', $wardUserIds)
            ->with(['user:id,name', 'academicClass:id,name'])
            ->get();

        $since = Carbon::today()->subDays(30);

        $wards = $students->map(function ($student) use ($since) {
            $rows = Attendance::where('attendable_type', MorphAlias::AcademicStudent->value)
                ->where('attendable_id', $student->id)
                ->where('date', '>=', $since)
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            $present = (int) ($rows[AttendanceStatus::PRESENT->value]?->count ?? 0);
            $absent  = (int) ($rows[AttendanceStatus::ABSENT->value]?->count  ?? 0);
            $total   = $present + $absent;

            return [
                'name'    => $student->user?->name,
                'class'   => $student->academicClass?->name,
                'present' => $present,
                'absent'  => $absent,
                'total'   => $total,
                'rate'    => $total > 0 ? round(($present / $total) * 100, 1) : null,
            ];
        })->values();

        return response()->json(['wards' => $wards]);
    }
}
