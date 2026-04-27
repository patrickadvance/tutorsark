<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Student;

use App\Http\Controllers\Controller;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\TimetableManagement\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyTimetableWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $academicStudent = AcademicStudent::where('user_id', $user->id)
            ->with('academicClass:id')
            ->latest()
            ->first();

        if (! $academicStudent) {
            return response()->json(['entries' => []]);
        }

        $timetable = Timetable::where('academic_class_id', $academicStudent->academic_class_id)
            ->with([
                'entries.period:id,name,start_time,end_time,is_break',
                'entries.subjectAllocation.subject:id,name',
                'entries.subjectAllocation.teacher:id,name',
                'entries.classRoom:id,name',
            ])
            ->latest('published_at')
            ->first();

        if (! $timetable) {
            return response()->json(['entries' => []]);
        }

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        $entries = $timetable->entries
            ->sortBy(['day_of_week', 'period.start_time'])
            ->map(fn ($entry) => [
                'day'       => $days[$entry->day_of_week - 1] ?? 'Unknown',
                'period'    => $entry->period?->name,
                'start'     => $entry->period?->start_time,
                'end'       => $entry->period?->end_time,
                'subject'   => $entry->subjectAllocation?->subject?->name,
                'teacher'   => $entry->subjectAllocation?->teacher?->name,
                'room'      => $entry->classRoom?->name,
                'is_break'  => (bool) $entry->period?->is_break,
            ])
            ->values();

        return response()->json(['entries' => $entries]);
    }
}
