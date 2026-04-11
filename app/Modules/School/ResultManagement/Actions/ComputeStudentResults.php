<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Support\Facades\DB;

class ComputeStudentResults
{
    public function handle(AcademicClass $academic_class, Term $term): void
    {
        $students = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->get();

        // All subject results for these students × this term
        $subjectResults = SubjectResult::where('term_id', $term->id)
            ->whereIn('academic_student_id', $students->pluck('id'))
            ->get()
            ->groupBy('academic_student_id');

        // Build entries for ranking (highest aggregate total first)
        $entries = $students->map(function (AcademicStudent $student) use ($subjectResults) {
            $srs = $subjectResults->get($student->id, collect());

            $totalSubjects  = $srs->count();
            $subjectsPassed = $srs->filter(
                fn ($r) => $r->grade && strtoupper(substr($r->grade, 0, 1)) !== 'F'
            )->count();
            $totalScore     = (float) $srs->sum('total_score');
            $averageScore   = $totalSubjects > 0 ? round($totalScore / $totalSubjects, 2) : 0.0;
            $gpa            = $totalSubjects > 0
                ? round((float) $srs->avg('grade_point'), 2)
                : null;

            return compact('student', 'totalSubjects', 'subjectsPassed', 'totalScore', 'averageScore', 'gpa');
        })->sortByDesc('totalScore')->values();

        $classSize = $entries->count();

        DB::transaction(function () use ($entries, $term, $classSize) {
            // Do not overwrite already-published student results
            $publishedStudentIds = StudentResult::where('term_id', $term->id)
                ->whereIn('academic_student_id', collect($entries)->pluck('student.id'))
                ->where('is_published', true)
                ->pluck('academic_student_id')
                ->all();

            foreach ($entries as $position => $entry) {
                /** @var AcademicStudent $student */
                $student = $entry['student'];

                if (in_array($student->id, $publishedStudentIds)) {
                    continue;
                }

                StudentResult::updateOrCreate(
                    [
                        'academic_student_id' => $student->id,
                        'term_id'             => $term->id,
                    ],
                    [
                        'total_subjects'      => $entry['totalSubjects'],
                        'subjects_passed'     => $entry['subjectsPassed'],
                        'total_score'         => $entry['totalScore'],
                        'average_score'       => $entry['averageScore'],
                        'grade_point_average' => $entry['gpa'],
                        'class_position'      => $position + 1,
                        'class_size'          => $classSize,
                    ]
                );
            }
        });
    }
}
