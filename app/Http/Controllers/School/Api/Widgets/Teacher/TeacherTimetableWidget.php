<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Teacher;

use App\Http\Controllers\Controller;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherTimetableWidget extends Controller
{
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $allocationIds = SubjectAllocation::where('teacher_id', $user->id)->pluck('id');

        if ($allocationIds->isEmpty()) {
            return response()->json(['entries' => []]);
        }

        $entries = TimetableEntry::whereIn('subject_allocation_id', $allocationIds)
            ->whereHas('timetable', fn ($q) => $q->whereNotNull('published_at'))
            ->with([
                'period:id,name,start_time,end_time',
                'subjectAllocation.subject:id,name',
                'subjectAllocation.academicClass:id,name',
                'classRoom:id,name',
            ])
            ->orderBy('day_of_week')
            ->get()
            ->map(fn ($entry) => [
                'day'     => self::DAYS[$entry->day_of_week - 1] ?? 'Unknown',
                'period'  => $entry->period?->name,
                'start'   => $entry->period?->start_time,
                'end'     => $entry->period?->end_time,
                'subject' => $entry->subjectAllocation?->subject?->name,
                'class'   => $entry->subjectAllocation?->academicClass?->name,
                'room'    => $entry->classRoom?->name,
            ])
            ->values();

        return response()->json(['entries' => $entries]);
    }
}
