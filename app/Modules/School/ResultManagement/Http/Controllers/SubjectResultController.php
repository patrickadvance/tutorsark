<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Actions\ComputeSubjectResults;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SubjectResultController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display computed results for a class × subject × term.
     */
    public function index(Request $request, AcademicClass $academic_class, Subject $subject, Term $term): Response
    {
        $this->authorize('viewAny', Score::class);

        $academic_class->load('session');

        $terms = Term::where('academic_session_id', $academic_class->academic_session_id)
            ->orderBy('position')
            ->get();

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

        $subjectResults = SubjectResult::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->whereIn('academic_student_id', $students->pluck('id'))
            ->get()
            ->keyBy('academic_student_id');

        $rawScores = Score::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->whereIn('academic_student_id', $students->pluck('id'))
            ->get()
            ->keyBy(fn (Score $s) => "{$s->academic_student_id}_{$s->score_type_id}");

        $results = $students->map(function (AcademicStudent $student) use ($subjectResults, $rawScores, $scoreTypes) {
            $result = $subjectResults->get($student->id);

            $scores = $scoreTypes->mapWithKeys(function (ScoreType $st) use ($student, $rawScores) {
                $score = $rawScores->get("{$student->id}_{$st->id}");

                return [$st->id => $score ? (string) $score->score : ''];
            });

            return [
                'student'        => ['id' => $student->id, 'uuid' => $student->uuid, 'name' => $student->user?->name ?? '—'],
                'scores'         => $scores,
                'total_score'    => $result ? (string) $result->total_score : null,
                'grade'          => $result?->grade,
                'grade_point'    => $result ? (string) $result->grade_point : null,
                'remark'         => $result?->remark,
                'class_position' => $result?->class_position,
                'class_size'     => $result?->class_size,
                'is_published'   => $result?->is_published ?? false,
            ];
        })->sortBy(fn ($row) => $row['class_position'] ?? PHP_INT_MAX)->values();

        $hasResults  = $subjectResults->isNotEmpty();
        $isPublished = $hasResults && $subjectResults->every(fn ($r) => $r->is_published);

        $studentResultsPublished = StudentResult::where('term_id', $term->id)
            ->whereIn('academic_student_id', $students->pluck('id'))
            ->where('is_published', true)
            ->exists();

        $computed = $subjectResults->values();
        $stats    = $hasResults ? [
            'total_students' => $computed->count(),
            'average'        => (string) round((float) $computed->avg('total_score'), 2),
            'highest'        => (string) $computed->max('total_score'),
            'lowest'         => (string) $computed->min('total_score'),
            'computed_at'    => (string) $computed->max('updated_at'),
        ] : null;

        return Inertia::render('school/modules/class-management/academic-classes/results/Index', [
            'academicClass' => [
                'uuid'    => $academic_class->uuid,
                'name'    => $academic_class->name,
                'session' => $academic_class->session
                    ? ['uuid' => $academic_class->session->uuid, 'name' => $academic_class->session->name]
                    : null,
            ],
            'subject' => [
                'uuid' => $subject->uuid,
                'id'   => $subject->id,
                'name' => $subject->name,
                'code' => $subject->code,
            ],
            'terms' => $terms->map(fn (Term $t) => [
                'uuid'   => $t->uuid,
                'name'   => $t->name,
                'status' => $t->status->value,
            ]),
            'activeTerm' => [
                'uuid' => $term->uuid,
                'name' => $term->name,
            ],
            'scoreTypes' => $scoreTypes->map(fn (ScoreType $st) => [
                'id'        => $st->id,
                'name'      => $st->name,
                'code'      => $st->code,
                'max_score' => (string) $st->max_score,
            ]),
            'results'                => $results,
            'hasResults'             => $hasResults,
            'isPublished'            => $isPublished,
            'studentResultsPublished'=> $studentResultsPublished,
            'stats'                  => $stats,
        ]);
    }

    /**
     * Compute (or recompute) results from current Score records.
     */
    public function compute(Request $request, AcademicClass $academic_class, Subject $subject, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        (new ComputeSubjectResults())->handle($academic_class, $subject, $term);

        return back()->with('success', 'Results computed successfully.');
    }

    /**
     * Publish all results for this class × subject × term.
     */
    public function publish(Request $request, AcademicClass $academic_class, Subject $subject, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        $studentIds = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->pluck('id');

        SubjectResult::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->whereIn('academic_student_id', $studentIds)
            ->update([
                'is_published' => true,
                'published_at' => now(),
                'published_by' => Auth::id(),
            ]);

        return back()->with('success', 'Results published successfully.');
    }

    /**
     * Unpublish all results for this class × subject × term.
     */
    public function unpublish(Request $request, AcademicClass $academic_class, Subject $subject, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        $studentIds = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->pluck('id');

        abort_if(
            StudentResult::where('term_id', $term->id)
                ->whereIn('academic_student_id', $studentIds)
                ->where('is_published', true)
                ->exists(),
            403,
            'Subject results cannot be unpublished after student results have been published.'
        );

        SubjectResult::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->whereIn('academic_student_id', $studentIds)
            ->update([
                'is_published' => false,
                'published_at' => null,
                'published_by' => null,
            ]);

        return back()->with('success', 'Results unpublished.');
    }
}
