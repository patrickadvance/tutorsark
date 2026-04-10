<?php

namespace App\Modules\School\TimetableManagement\Actions;

use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\TimetableManagement\Models\Period;
use App\Modules\School\TimetableManagement\Models\Timetable;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;

class UpsertTimetableEntry
{
    /**
     * Create or update a slot.  Returns ['ok' => true] or ['ok' => false, 'field' => ..., 'message' => ...].
     *
     * @return array{ok: bool, field?: string, message?: string}
     */
    public function handle(
        Timetable $timetable,
        Period $period,
        int $dayOfWeek,
        ?SubjectAllocation $allocation,
        ?ClassRoom $classRoom,
        ?string $notes,
    ): array {
        // ── Teacher conflict ──────────────────────────────────────────────────
        if ($allocation?->teacher_id) {
            $teacherConflict = TimetableEntry::where('period_id', $period->id)
                ->where('day_of_week', $dayOfWeek)
                ->where('timetable_id', '!=', $timetable->id)
                ->whereHas('timetable', fn ($q) => $q->where('term_id', $timetable->term_id))
                ->whereHas('subjectAllocation', fn ($q) => $q->where('teacher_id', $allocation->teacher_id))
                ->exists();

            if ($teacherConflict) {
                return [
                    'ok'      => false,
                    'field'   => 'subject_allocation_uuid',
                    'message' => 'This teacher is already assigned to another class during this slot.',
                ];
            }
        }

        // ── Classroom conflict ────────────────────────────────────────────────
        if ($classRoom) {
            $roomConflict = TimetableEntry::where('period_id', $period->id)
                ->where('day_of_week', $dayOfWeek)
                ->where('timetable_id', '!=', $timetable->id)
                ->where('class_room_id', $classRoom->id)
                ->whereHas('timetable', fn ($q) => $q->where('term_id', $timetable->term_id))
                ->exists();

            if ($roomConflict) {
                return [
                    'ok'      => false,
                    'field'   => 'class_room_uuid',
                    'message' => 'This classroom is already in use during this slot in another class.',
                ];
            }
        }

        TimetableEntry::updateOrCreate(
            [
                'timetable_id' => $timetable->id,
                'period_id'    => $period->id,
                'day_of_week'  => $dayOfWeek,
            ],
            [
                'school_id'             => $timetable->school_id,
                'subject_allocation_id' => $allocation?->id,
                'class_room_id'         => $classRoom?->id,
                'notes'                 => $notes,
            ]
        );

        return ['ok' => true];
    }
}
