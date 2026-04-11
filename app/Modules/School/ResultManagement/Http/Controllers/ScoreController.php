<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Actions\ComputeSubjectResults;
use App\Modules\School\ResultManagement\Actions\DownloadScoreTemplate;
use App\Modules\School\ResultManagement\Actions\ImportScores;
use App\Modules\School\ResultManagement\Actions\SyncScores;
use App\Modules\School\ResultManagement\Http\Requests\SyncScoresRequest;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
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
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ScoreController extends Controller
{
    use AuthorizesRequests;

    /**
     * Redirect to the first available term's score sheet.
     * Handles entry from pages (e.g. subjects index) where no specific term is pre-selected.
     */
    public function redirect(AcademicClass $academic_class, Subject $subject): RedirectResponse
    {
        $this->authorize('viewAny', Score::class);

        $term = Term::where('academic_session_id', $academic_class->academic_session_id)
            ->orderBy('position')
            ->first();

        if (! $term) {
            return redirect()
                ->route('school.class-management.academic-classes.subjects.index', ['academic_class' => $academic_class->uuid])
                ->with('info', 'No terms have been set up for this session yet.');
        }

        return redirect()->route('school.class-management.academic-classes.subjects.scores.index', [
            'academic_class' => $academic_class->uuid,
            'subject'        => $subject->uuid,
            'term'           => $term->uuid,
        ]);
    }

    /**
     * Score sheet for a specific subject allocation (class × subject × term).
     * Term is a route segment: …/terms/{term}/scores
     */
    public function index(Request $request, AcademicClass $academic_class, Subject $subject, Term $term): Response
    {
        $this->authorize('viewAny', Score::class);

        $academic_class->load(['session']);

        // All terms for this session (for the tab pills in the UI)
        $terms = Term::where('academic_session_id', $academic_class->academic_session_id)
            ->orderBy('position')
            ->get();

        // Score types for this class
        $scoreTypes = ScoreType::where('academic_class_id', $academic_class->id)
            ->where('is_active', true)
            ->orderBy('position')
            ->get();

        // Enrolled students for this class
        $students = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->with('user')
            ->get()
            ->sortBy('user.name')
            ->values();

        $isPublished = SubjectResult::where('term_id', $term->id)
            ->where('subject_id', $subject->id)
            ->whereIn('academic_student_id', $students->pluck('id'))
            ->where('is_published', true)
            ->exists();

        // Existing scores grid for this subject × term
        $existingScores = Score::where('term_id', $term->id)
                ->where('subject_id', $subject->id)
                ->whereIn('academic_student_id', $students->pluck('id'))
                ->get()
                ->keyBy(fn (Score $s) => "{$s->academic_student_id}_{$s->score_type_id}");

        // Build grid: { student_id => { score_type_id => score_value } }
        $scoreGrid = $students->mapWithKeys(function (AcademicStudent $student) use ($scoreTypes, $existingScores) {
            return [
                $student->id => $scoreTypes->mapWithKeys(function (ScoreType $st) use ($student, $existingScores) {
                    $score = $existingScores->get("{$student->id}_{$st->id}");
                    return [$st->id => $score ? (string) $score->score : ''];
                }),
            ];
        });

        return Inertia::render('school/modules/class-management/academic-classes/scores/Index', [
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
                'uuid'      => $st->uuid,
                'name'      => $st->name,
                'code'      => $st->code,
                'max_score' => (string) $st->max_score,
            ]),
            'students' => $students->map(fn (AcademicStudent $s) => [
                'id'   => $s->id,
                'uuid' => $s->uuid,
                'name' => $s->user?->name ?? '—',
            ]),
            'scoreGrid'   => $scoreGrid,
            'isPublished' => $isPublished,
        ]);
    }

    /**
     * Batch-save scores for a class × subject × term.
     */
    public function sync(SyncScoresRequest $request, AcademicClass $academic_class, Subject $subject, Term $term): RedirectResponse
    {
        abort_if(
            SubjectResult::where('term_id', $term->id)
                ->where('subject_id', $subject->id)
                ->whereIn('academic_student_id', AcademicStudent::where('academic_class_id', $academic_class->id)->pluck('id'))
                ->where('is_published', true)
                ->exists(),
            403,
            'Scores cannot be modified after results have been published.'
        );

        /** @var User $user */
        $user = Auth::user();

        (new SyncScores())->handle($request->validated('scores'), $academic_class, $subject, $term, $user);
        (new ComputeSubjectResults())->handle($academic_class, $subject, $term);

        return back()->with('success', 'Scores saved and results computed.');
    }

    /**
     * Download a pre-filled Excel template for bulk score entry.
     */
    public function downloadTemplate(Request $request, AcademicClass $academic_class, Subject $subject, Term $term): BinaryFileResponse
    {
        $this->authorize('viewAny', Score::class);

        /** @var User $user */
        $user = Auth::user();

        return (new DownloadScoreTemplate())->handle($academic_class, $subject, $term, $user);
    }

    /**
     * Import scores from an uploaded Excel file (the downloaded template).
     * Matches students by UUID (column A) and score types by code from the heading row.
     */
    public function importScores(Request $request, AcademicClass $academic_class, Subject $subject, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        abort_if(
            SubjectResult::where('term_id', $term->id)
                ->where('subject_id', $subject->id)
                ->whereIn('academic_student_id', AcademicStudent::where('academic_class_id', $academic_class->id)->pluck('id'))
                ->where('is_published', true)
                ->exists(),
            403,
            'Scores cannot be modified after results have been published.'
        );

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        (new ImportScores())->handle(
            $request->file('file'), 
            $academic_class, 
            $subject, 
            $term, 
            $user
        );
        (new ComputeSubjectResults())->handle($academic_class, $subject, $term);

        return back()->with('success', 'Scores imported and results computed.');
    }
}
