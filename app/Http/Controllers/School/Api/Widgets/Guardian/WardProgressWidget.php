<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Guardian;

use App\Http\Controllers\Controller;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WardProgressWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $wardUserIds = Guardian::where('guardian_id', $user->id)
            ->pluck('student_id');

        if ($wardUserIds->isEmpty()) {
            return response()->json(['wards' => []]);
        }

        $students = AcademicStudent::whereIn('user_id', $wardUserIds)
            ->with([
                'user:id,name',
                'academicClass:id,name',
            ])
            ->get();

        $wards = $students->map(function ($student) {
            $latestResult = StudentResult::where('academic_student_id', $student->id)
                ->where('is_published', true)
                ->with('term:id,name')
                ->latest('published_at')
                ->first();

            return [
                'name'           => $student->user?->name,
                'class'          => $student->academicClass?->name,
                'term'           => $latestResult?->term?->name,
                'average_score'  => $latestResult?->average_score,
                'gpa'            => $latestResult?->grade_point_average,
                'class_position' => $latestResult?->class_position,
                'class_size'     => $latestResult?->class_size,
                'is_promoted'    => $latestResult?->is_promoted,
            ];
        });

        return response()->json(['wards' => $wards]);
    }
}
