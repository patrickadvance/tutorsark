<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncScores
{
    public function handle(
        array $scores,
        AcademicClass $academic_class,
        Subject $subject,
        Term $term,
        User $user,
    ): void {
        $subjectId = $subject->id;

        DB::transaction(function () use ($scores, $academic_class, $term, $user, $subjectId) {
            $scoreTypeCache = ScoreType::whereIn('id', collect($scores)->pluck('score_type_id')->unique())
                ->get()
                ->keyBy('id');

            foreach ($scores as $entry) {
                $studentId   = $entry['academic_student_id'];
                $scoreTypeId = $entry['score_type_id'];
                $value       = $entry['score'];

                $scoreType = $scoreTypeCache->get($scoreTypeId);
                if ($scoreType && $value !== null && $value !== '' && (float) $value > (float) $scoreType->max_score) {
                    throw ValidationException::withMessages([
                        'scores' => "Score for {$scoreType->name} cannot exceed {$scoreType->max_score}.",
                    ]);
                }

                if ($value === null || $value === '') {
                    Score::where('academic_student_id', $studentId)
                        ->where('term_id', $term->id)
                        ->where('subject_id', $subjectId)
                        ->where('score_type_id', $scoreTypeId)
                        ->delete();
                } else {
                    Score::updateOrCreate(
                        [
                            'academic_student_id' => $studentId,
                            'term_id'             => $term->id,
                            'subject_id'          => $subjectId,
                            'score_type_id'       => $scoreTypeId,
                        ],
                        [
                            'school_id'   => $academic_class->school_id,
                            'score'       => (float) $value,
                            'recorded_by' => $user->id,
                        ]
                    );
                }
            }
        });
    }
}
