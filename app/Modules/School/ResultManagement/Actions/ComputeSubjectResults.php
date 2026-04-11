<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Support\Facades\DB;

class ComputeSubjectResults
{
    public function handle(AcademicClass $academic_class, Subject $subject, Term $term): void
    {
        $academic_class->load('gradingSystem.scales');

        $students = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->get();

        // Sum all Score records per student for this subject × term
        $scores = Score::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->whereIn('academic_student_id', $students->pluck('id'))
            ->get()
            ->groupBy('academic_student_id');

        $gradingSystem = $academic_class->gradingSystem;
        $scales        = $gradingSystem ? $gradingSystem->scales : collect();

        // Sort highest → lowest so that position 1 = best score
        $entries = $students->map(function (AcademicStudent $student) use ($scores) {
            $total = $scores->get($student->id, collect())->sum(fn ($s) => (float) $s->score);

            return ['student' => $student, 'total' => $total];
        })->sortByDesc('total')->values();

        $classSize = $entries->count();

        // IDs of students whose subject result is already published — must not be overwritten.
        $publishedStudentIds = SubjectResult::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->where('is_published', true)
            ->pluck('academic_student_id')
            ->all();

        DB::transaction(function () use ($entries, $scales, $gradingSystem, $subject, $term, $classSize, $publishedStudentIds) {
            foreach ($entries as $position => $entry) {
                /** @var AcademicStudent $student */
                $student = $entry['student'];
                $total   = $entry['total'];

                // Never overwrite a published result.
                if (in_array($student->id, $publishedStudentIds)) {
                    continue;
                }

                $scale = $scales->first(
                    fn ($s) => $total >= (float) $s->min_score && $total <= (float) $s->max_score
                );

                SubjectResult::updateOrCreate(
                    [
                        'academic_student_id' => $student->id,
                        'subject_id'          => $subject->id,
                        'term_id'             => $term->id,
                    ],
                    [
                        'grading_system_id' => $gradingSystem?->id,
                        'total_score'       => $total,
                        'grade'             => $scale?->grade,
                        'grade_point'       => $scale?->grade_point,
                        'remark'            => $scale?->remark,
                        'class_position'    => $position + 1,
                        'class_size'        => $classSize,
                    ]
                );
            }
        });
    }
}
