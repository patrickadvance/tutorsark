<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Exports\ScoreTemplateExport;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DownloadScoreTemplate
{
    public function handle(
        AcademicClass $academic_class,
        Subject $subject,
        Term $term,
        User $user,
    ): BinaryFileResponse {
        $academic_class->load(['session', 'classRoom']);

        $scoreTypes = ScoreType::where('academic_class_id', $academic_class->id)
            ->where('is_active', true)
            ->orderBy('position')
            ->get();

        $students = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->with('user')
            ->get()
            ->sortBy('user.name')
            ->values();

        $existingScores = Score::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->whereIn('academic_student_id', $students->pluck('id'))
            ->get()
            ->keyBy(fn (Score $s) => "{$s->academic_student_id}_{$s->score_type_id}");

        $allocation = SubjectAllocation::where('academic_class_id', $academic_class->id)
            ->where('subject_id', $subject->id)
            ->with('teacher')
            ->first();
        $subjectTeacher = $allocation?->teacher?->name ?? '';

        $termName = $term->name;
        $fileName = implode('_', [
            str_replace([' ', '/'], '_', $academic_class->name),
            str_replace([' ', '/'], '_', $subject->code),
            str_replace([' ', '/'], '_', $termName),
            'scores.xlsx',
        ]);

        return Excel::download(
            new ScoreTemplateExport(
                students:       $students,
                scoreTypes:     $scoreTypes,
                existingScores: $existingScores,
                sheetTitle:     "{$subject->code} - {$termName}",
                schoolName:     tenant('name') ?? '',
                className:      $academic_class->name,
                sessionName:    $academic_class->session?->name ?? '',
                subjectName:    $subject->name,
                subjectCode:    $subject->code,
                termName:       $termName,
                subjectTeacher: $subjectTeacher,
                classRoom:      $academic_class->classRoom?->name ?? '',
                generatedBy:    $user->name,
            ),
            $fileName,
        );
    }
}
