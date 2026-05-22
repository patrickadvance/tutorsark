<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Student;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MyAttendanceWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $academicStudent = AcademicStudent::where('user_id', $user->id)
            ->latest()
            ->first();

        if (! $academicStudent) {
            return response()->json(['summary' => null, 'records' => []]);
        }

        $since = Carbon::today()->subDays(30);

        $records = Attendance::where('attendable_type', MorphAlias::AcademicStudent->value)
            ->where('attendable_id', $academicStudent->id)
            ->where('date', '>=', $since)
            ->orderByDesc('date')
            ->take(30)
            ->get(['date', 'status', 'is_late', 'is_excused']);

        $present = $records->filter(fn ($r) => $r->status === AttendanceStatus::PRESENT)->count();
        $absent  = $records->filter(fn ($r) => $r->status === AttendanceStatus::ABSENT)->count();
        $late    = $records->filter(fn ($r) => (bool) $r->is_late)->count();
        $total   = $records->count();

        return response()->json([
            'summary' => [
                'total'   => $total,
                'present' => $present,
                'absent'  => $absent,
                'late'    => $late,
                'rate'    => $total > 0 ? round(($present / $total) * 100, 1) : null,
            ],
            'records' => $records->map(fn ($r) => [
                'date'       => $r->date->toDateString(),
                'status'     => $r->status?->value,
                'is_late'    => (bool) $r->is_late,
                'is_excused' => (bool) $r->is_excused,
            ])->values(),
        ]);
    }
}
