<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Student;

use App\Http\Controllers\Controller;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyResultsWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $studentIds = AcademicStudent::where('user_id', $user->id)->pluck('id');

        if ($studentIds->isEmpty()) {
            return response()->json(['results' => []]);
        }

        $results = StudentResult::whereIn('academic_student_id', $studentIds)
            ->where('is_published', true)
            ->with(['term:id,name', 'academicStudent.academicClass:id,name'])
            ->latest('published_at')
            ->take(5)
            ->get()
            ->map(fn ($r) => [
                'term'               => $r->term?->name,
                'class'              => $r->academicStudent?->academicClass?->name,
                'total_score'        => $r->total_score,
                'average_score'      => $r->average_score,
                'gpa'                => $r->grade_point_average,
                'class_position'     => $r->class_position,
                'class_size'         => $r->class_size,
                'subjects_passed'    => $r->subjects_passed,
                'total_subjects'     => $r->total_subjects,
                'is_promoted'        => $r->is_promoted,
                'published_at'       => $r->published_at?->toDateString(),
            ]);

        return response()->json(['results' => $results]);
    }
}
