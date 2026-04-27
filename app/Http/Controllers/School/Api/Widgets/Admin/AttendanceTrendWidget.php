<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns 14 days of attendance data for a trend line chart.
 * Each entry: date, present count, absent count, rate (%).
 *
 * Gate: attendance.view
 */
class AttendanceTrendWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(! $request->user()->can('attendance.view'), 403);

        $days = collect(range(13, 0))
            ->map(fn ($offset) => now()->subDays($offset)->toDateString());

        // Single aggregation query covering all 14 days.
        $records = Attendance::query()
            ->whereIn('date', $days)
            ->selectRaw('date, status, COUNT(*) as count')
            ->groupBy('date', 'status')
            ->get()
            ->groupBy('date');

        $data = $days->map(function ($date) use ($records) {
            $dayRecords = $records->get($date, collect());
            $present    = (int) ($dayRecords->firstWhere('status', AttendanceStatus::PRESENT->value)?->count ?? 0);
            $absent     = (int) ($dayRecords->firstWhere('status', AttendanceStatus::ABSENT->value)?->count  ?? 0);
            $total      = $present + $absent;

            return [
                'date'    => $date,
                'label'   => Carbon::parse($date)->format('M j'),
                'present' => $present,
                'absent'  => $absent,
                'rate'    => $total > 0 ? round(($present / $total) * 100, 1) : null,
            ];
        });

        return response()->json(['trend' => $data->values()]);
    }
}
