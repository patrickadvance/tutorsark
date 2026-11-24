<?php

namespace App\Modules\School\AttendanceManagement\Actions;

use App\Modules\School\AttendanceManagement\Models\Attendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Create or update attendance for many attendees in one context on one day.
 *
 * Check-in/out times already captured (e.g. by the ID-card scanner) are preserved.
 * Shared by the web attendance screens and the /api/v1 attendance endpoint.
 */
class UpsertAttendanceRecords
{
    /**
     * @param  list<array{attendable_id: int, status: string, is_late?: bool, is_excused?: bool, remarks?: ?string, check_in?: ?string, check_out?: ?string}>  $records
     */
    public function handle(
        array $records,
        string $attendableType,
        string $contextableType,
        int $contextableId,
        string $date,
    ): void {
        $attendableIds = array_column($records, 'attendable_id');

        $existingMap = Attendance::where([
            'school_id' => tenant('id'),
            'attendable_type' => $attendableType,
            'contextable_type' => $contextableType,
            'contextable_id' => $contextableId,
            'date' => $date,
        ])
            ->whereIn('attendable_id', $attendableIds)
            ->get()
            ->keyBy('attendable_id');

        DB::transaction(function () use ($records, $attendableType, $contextableType, $contextableId, $date, $existingMap) {
            foreach ($records as $record) {
                $existing = $existingMap->get($record['attendable_id']);

                Attendance::updateOrCreate(
                    [
                        'school_id' => tenant('id'),
                        'attendable_type' => $attendableType,
                        'attendable_id' => $record['attendable_id'],
                        'contextable_type' => $contextableType,
                        'contextable_id' => $contextableId,
                        'date' => $date,
                    ],
                    [
                        'status' => $record['status'],
                        'is_late' => $record['status'] === 'present' ? (bool) ($record['is_late'] ?? false) : false,
                        'is_excused' => $record['status'] === 'absent' ? (bool) ($record['is_excused'] ?? false) : false,
                        'remarks' => $record['remarks'] ?? null,
                        'check_in' => $existing?->check_in ?? ($record['check_in'] ?? null),
                        'check_out' => $existing?->check_out ?? ($record['check_out'] ?? null),
                        'check_in_by' => $existing?->check_in
                            ? $existing->check_in_by
                            : (($record['check_in'] ?? null) ? Auth::id() : null),
                        'check_out_by' => $existing?->check_out
                            ? $existing->check_out_by
                            : (($record['check_out'] ?? null) ? Auth::id() : null),
                    ],
                );
            }
        });
    }
}
