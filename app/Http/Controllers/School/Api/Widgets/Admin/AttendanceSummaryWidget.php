<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceSummaryWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('attendance.view'), 403);

        $today = Carbon::today();

        /** @var \Illuminate\Support\Collection<string, object{status: string, count: int}> $rows */
        $rows = Attendance::whereDate('date', $today)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $present = (int) ($rows[AttendanceStatus::PRESENT->value]?->count ?? 0);
        $absent  = (int) ($rows[AttendanceStatus::ABSENT->value]?->count  ?? 0);
        $total   = $present + $absent;

        return response()->json([
            'date'    => $today->toDateString(),
            'present' => $present,
            'absent'  => $absent,
            'total'   => $total,
            'rate'    => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ]);
    }
}
