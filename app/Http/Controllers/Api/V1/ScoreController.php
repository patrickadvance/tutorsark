<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SyncClassScoresRequest;
use App\Http\Resources\V1\ScoreResource;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Actions\ComputeSubjectResults;
use App\Modules\School\ResultManagement\Actions\SyncScores;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Grading: continuous-assessment and exam scores for a class × subject × term.
 */
class ScoreController extends Controller
{
    public function index(AcademicClass $academicClass, Subject $subject, Term $term): AnonymousResourceCollection
    {
        Gate::authorize('view', $academicClass);
        Gate::authorize('viewAny', Score::class);

        return ScoreResource::collection($this->scoresFor($academicClass, $subject, $term));
    }

    /**
     * Replace the given scores (a null score clears it), then recompute subject results.
     */
    public function update(SyncClassScoresRequest $request, AcademicClass $academicClass, Subject $subject, Term $term): AnonymousResourceCollection
    {
        Gate::authorize('view', $academicClass);

        abort_if(
            SubjectResult::query()
                ->where('term_id', $term->id)
                ->where('subject_id', $subject->id)
                ->whereIn('academic_student_id', AcademicStudent::query()->where('academic_class_id', $academicClass->id)->select('id'))
                ->where('is_published', true)
                ->exists(),
            Response::HTTP_CONFLICT,
            'Scores cannot be modified after results have been published.',
        );

        (new SyncScores)->handle($request->scoreEntries(), $academicClass, $subject, $term, $request->user());
        (new ComputeSubjectResults)->handle($academicClass, $subject, $term);

        return ScoreResource::collection($this->scoresFor($academicClass, $subject, $term));
    }

    private function scoresFor(AcademicClass $academicClass, Subject $subject, Term $term)
    {
        return Score::query()
            ->where('subject_id', $subject->id)
            ->where('term_id', $term->id)
            ->whereIn('academic_student_id', AcademicStudent::query()->where('academic_class_id', $academicClass->id)->select('id'))
            ->orderBy('academic_student_id')
            ->orderBy('score_type_id')
            ->get();
    }
}
