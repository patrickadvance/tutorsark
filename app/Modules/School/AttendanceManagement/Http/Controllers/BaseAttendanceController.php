<?php

namespace App\Modules\School\AttendanceManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\AttendanceManagement\Services\CalendarDayService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

abstract class BaseAttendanceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected readonly CalendarDayService $calendarDay,
    ) {}

    /**
     * Resolve a date from the request, defaulting to today.
     * Rejects any non-YYYY-MM-DD string and falls back to today.
     */
    protected function resolveDate(Request $request): string
    {
        $date = $request->input('date', now()->toDateString());

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            ? $date
            : now()->toDateString();
    }

    /**
     * Return a redirect-back error if the date is a holiday or weekend.
     * Returns null when attendance can proceed normally.
     */
    protected function blockNonSchoolDay(string $date, string $attendeeType): ?RedirectResponse
    {
        $dayStatus = $this->calendarDay->getDayStatus($date, $attendeeType);

        if ($dayStatus['status'] === 'holiday') {
            $suffix = $dayStatus['event_title'] ? " ({$dayStatus['event_title']})" : '';
            return back()->withErrors(['date' => "Attendance cannot be recorded on a holiday{$suffix}."]);
        }

        if ($dayStatus['status'] === 'weekend') {
            return back()->withErrors(['date' => 'Attendance cannot be recorded on a non-school day.']);
        }

        return null;
    }

    /**
     * Build a map of attendable_id → { status, remarks, check_in, check_out }
     * from a collection of Attendance rows.
     */
    protected function buildRecordMap(Collection $rows): array
    {
        $map = [];

        foreach ($rows as $row) {
            $map[$row->attendable_id] = [
                'status'     => $row->status->value,
                'is_late'    => (bool) $row->is_late,
                'is_excused' => (bool) $row->is_excused,
                'remarks'    => $row->remarks,
                'check_in'   => $row->check_in?->format('H:i'),
                'check_out'  => $row->check_out?->format('H:i'),
            ];
        }

        return $map;
    }

    /**
     * Pre-load existing attendance rows then upsert all records in a single transaction.
     * Preserves existing check_in / check_out times and their recorded-by IDs.
     */
    protected function upsertAttendanceRecords(
        array  $records,
        string $attendableType,
        string $contextableType,
        int    $contextableId,
        string $date,
    ): void {
        $attendableIds = array_column($records, 'attendable_id');

        $existingMap = Attendance::where([
            'school_id'        => tenant('id'),
            'attendable_type'  => $attendableType,
            'contextable_type' => $contextableType,
            'contextable_id'   => $contextableId,
            'date'             => $date,
        ])
        ->whereIn('attendable_id', $attendableIds)
        ->get()
        ->keyBy('attendable_id');

        DB::transaction(function () use ($records, $attendableType, $contextableType, $contextableId, $date, $existingMap) {
            foreach ($records as $record) {
                $existing = $existingMap->get($record['attendable_id']);

                Attendance::updateOrCreate(
                    [
                        'school_id'        => tenant('id'),
                        'attendable_type'  => $attendableType,
                        'attendable_id'    => $record['attendable_id'],
                        'contextable_type' => $contextableType,
                        'contextable_id'   => $contextableId,
                        'date'             => $date,
                    ],
                    [
                        'status'       => $record['status'],
                        'is_late'      => $record['status'] === 'present' ? (bool) ($record['is_late']    ?? false) : false,
                        'is_excused'   => $record['status'] === 'absent'  ? (bool) ($record['is_excused'] ?? false) : false,
                        'remarks'      => $record['remarks'] ?? null,
                        'check_in'     => $existing?->check_in    ?? ($record['check_in']  ?? null),
                        'check_out'    => $existing?->check_out   ?? ($record['check_out'] ?? null),
                        'check_in_by'  => $existing?->check_in
                            ? $existing->check_in_by
                            : (($record['check_in']  ?? null) ? Auth::id() : null),
                        'check_out_by' => $existing?->check_out
                            ? $existing->check_out_by
                            : (($record['check_out'] ?? null) ? Auth::id() : null),
                    ],
                );
            }
        });
    }

    /**
     * Compute per-attendee summary metrics from a grouped status-count collection.
     * Returns an array with present/absent/late/excused totals and an attendance percentage.
     */
    protected function computeAttendeeMetrics(Collection $groupedCounts, int $totalSessions): array
    {
        $present = 0;
        $late    = 0;
        $absent  = 0;
        $excused = 0;

        foreach ($groupedCounts as $row) {
            $total = (int) $row->total;
            if ($row->status === 'present') {
                $present += $total;          // late arrivals are still present
                if ($row->is_late) $late += $total;
            } else {
                if ($row->is_excused) $excused += $total;
                else                  $absent  += $total;
            }
        }

        $taken = $present + $absent + $excused;

        return [
            'present'        => $present,
            'absent'         => $absent,
            'late'           => $late,       // subset of present
            'excused'        => $excused,
            'total_taken'    => $taken,
            'total_sessions' => $totalSessions,
            'percentage'     => $totalSessions > 0
                ? round($present / $totalSessions * 100, 1)
                : null,
        ];
    }
}
