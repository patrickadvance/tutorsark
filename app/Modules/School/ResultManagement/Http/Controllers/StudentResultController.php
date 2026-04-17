<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\DivisionHead;
use App\Modules\School\ResultManagement\Actions\ComputeStudentResults;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\ResultManagement\Models\StudentTrait;
use App\Modules\School\ResultManagement\Models\StudentTraitRating;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class StudentResultController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display aggregated student results for a class × term.
     */
    public function index(Request $request, AcademicClass $academic_class, Term $term): Response
    {
        $this->authorize('viewAny', Score::class);

        $academic_class->load(['session', 'teacher', 'arm.schoolClass.division']);

        $terms = Term::where('academic_session_id', $academic_class->academic_session_id)
            ->orderBy('position')
            ->get();

        // All subjects allocated to this class (for column headers)
        $subjects = SubjectAllocation::where('academic_class_id', $academic_class->id)
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->sortBy('name')
            ->values();

        $students = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->with('user.profile')
            ->get()
            ->sortBy('user.name')
            ->values();

        $studentIds = $students->pluck('id');

        // Aggregated student-level results
        $studentResults = StudentResult::where('term_id', $term->id)
            ->whereIn('academic_student_id', $studentIds)
            ->get()
            ->keyBy('academic_student_id');

        // Per-subject breakdown
        $subjectResults = SubjectResult::where('term_id', $term->id)
            ->whereIn('academic_student_id', $studentIds)
            ->get()
            ->groupBy('academic_student_id');

        $results = $students->map(function (AcademicStudent $student) use ($studentResults, $subjectResults, $subjects) {
            $sr  = $studentResults->get($student->id);
            $srs = $subjectResults->get($student->id, collect())->keyBy('subject_id');

            $subjectBreakdown = $subjects->mapWithKeys(function (Subject $subject) use ($srs) {
                $r = $srs->get($subject->id);

                return [$subject->id => $r ? [
                    'total_score'    => (string) $r->total_score,
                    'grade'          => $r->grade,
                    'grade_point'    => $r->grade_point !== null ? (string) $r->grade_point : null,
                    'class_position' => $r->class_position,
                ] : null];
            });

            return [
                'student'           => [
                    'id'     => $student->id,
                    'uuid'   => $student->uuid,
                    'name'   => $student->user?->name ?? '—',
                    'avatar' => $student->user?->avatar,
                ],
                'student_result_uuid'    => $sr?->uuid,
                'subject_results'   => $subjectBreakdown,
                'total_score'       => $sr ? (string) $sr->total_score : null,
                'average_score'     => $sr ? (string) $sr->average_score : null,
                'gpa'               => $sr && $sr->grade_point_average !== null ? (string) $sr->grade_point_average : null,
                'total_subjects'    => $sr?->total_subjects,
                'subjects_passed'   => $sr?->subjects_passed,
                'class_position'    => $sr?->class_position,
                'class_size'        => $sr?->class_size,
                'teacher_remarks'       => $sr?->teacher_remarks,
                'division_head_remarks' => $sr?->division_head_remarks,
                'is_published'          => $sr?->is_published ?? false,
            ];
        })->sortBy(fn ($row) => $row['class_position'] ?? PHP_INT_MAX)->values();

        $hasResults  = $studentResults->isNotEmpty();
        $isPublished = $hasResults && $studentResults->every(fn ($r) => $r->is_published);

        $stats = $hasResults ? [
            'total_students' => $studentResults->count(),
            'average'        => (string) round((float) $studentResults->avg('average_score'), 2),
            'highest'        => (string) $studentResults->max('average_score'),
            'lowest'         => (string) $studentResults->min('average_score'),
            'computed_at'    => (string) $studentResults->max('updated_at'),
        ] : null;

        $division     = $academic_class->arm?->schoolClass?->division;
        $divisionHead = $division
            ? DivisionHead::where('division_id', $division->id)
                ->where('academic_session_id', $academic_class->academic_session_id)
                ->first()
            : null;

        // ── Student Traits + Ratings ──────────────────────────────────────────
        $traits = StudentTrait::where('is_active', true)
            ->orderBy('category')
            ->orderBy('position')
            ->get();

        $traitRatings = StudentTraitRating::where('term_id', $term->id)
            ->whereIn('academic_student_id', $studentIds)
            ->get()
            ->groupBy('academic_student_id');

        $traitsById   = $traits->keyBy('id');
        $studentsById = $students->keyBy('id');
        $traitRatingsMap = [];
        foreach ($traitRatings as $studentId => $ratings) {
            $student = $studentsById->get($studentId);
            if (! $student) {
                continue;
            }
            $traitRatingsMap[$student->uuid] = [];
            foreach ($ratings as $rating) {
                $trait = $traitsById->get($rating->student_trait_id);
                if ($trait) {
                    $traitRatingsMap[$student->uuid][$trait->uuid] = $rating->rating;
                }
            }
        }

        return Inertia::render('school/modules/class-management/academic-classes/student-results/Index', [
            'academicClass' => [
                'uuid'      => $academic_class->uuid,
                'name'      => $academic_class->name,
                'headTitle' => $division?->head_title ?? 'Head Teacher',
                'session'   => $academic_class->session
                    ? ['uuid' => $academic_class->session->uuid, 'name' => $academic_class->session->name]
                    : null,
            ],
            'isClassTeacher' => Auth::id() !== null && (int) Auth::id() === (int) $academic_class->teacher_id,
            'isDivisionHead' => $divisionHead !== null && (int) Auth::id() === (int) $divisionHead->user_id,
            'terms' => $terms->map(fn (Term $t) => [
                'uuid'   => $t->uuid,
                'name'   => $t->name,
                'status' => $t->status->value,
            ]),
            'activeTerm' => [
                'uuid' => $term->uuid,
                'name' => $term->name,
            ],
            'subjects' => $subjects->map(fn (Subject $s) => [
                'id'   => $s->id,
                'uuid' => $s->uuid,
                'name' => $s->name,
                'code' => $s->code,
            ]),
            'results'     => $results,
            'hasResults'  => $hasResults,
            'isPublished' => $isPublished,
            'stats'       => $stats,
            'traits' => $traits->map(fn (StudentTrait $t) => [
                'uuid'     => $t->uuid,
                'name'     => $t->name,
                'category' => $t->category->value,
                'position' => $t->position,
            ]),
            'traitRatings' => [$term->uuid => $traitRatingsMap],
        ]);
    }

    /**
     * Compute (or recompute) aggregated student results for a class × term.
     */
    public function compute(Request $request, AcademicClass $academic_class, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        (new ComputeStudentResults())->handle($academic_class, $term);

        return back()->with('success', 'Student results computed successfully.');
    }

    /**
     * Publish all student results for this class × term.
     * All students must have a teacher comment before publishing.
     */
    public function publish(Request $request, AcademicClass $academic_class, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        $studentIds = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->pluck('id');

        $missingComments = StudentResult::where('term_id', $term->id)
            ->whereIn('academic_student_id', $studentIds)
            ->where(function ($q) {
                $q->whereNull('teacher_remarks')->orWhere('teacher_remarks', '');
            })
            ->exists();

        if ($missingComments) {
            return back()->withErrors(['publish' => 'All students must have a teacher comment before publishing.']);
        }

        $missingHeadRemarks = StudentResult::where('term_id', $term->id)
            ->whereIn('academic_student_id', $studentIds)
            ->where(function ($q) {
                $q->whereNull('division_head_remarks')->orWhere('division_head_remarks', '');
            })
            ->exists();

        if ($missingHeadRemarks) {
            return back()->withErrors(['publish' => 'All students must have a division head remark before publishing.']);
        }

        $academic_class->load(['session']);
        $sessionName = $academic_class->session?->name ?? '';

        /** @var \Illuminate\Database\Eloquent\Collection<int, StudentResult> $results */
        $results = StudentResult::where('term_id', $term->id)
            ->whereIn('academic_student_id', $studentIds)
            ->where('is_published', false)
            ->get();

        foreach ($results as $result) {
            $result->publish(
                className:   $academic_class->name,
                termName:    $term->name,
                sessionName: $sessionName,
            );
        }

        return back()->with('success', 'Student results published successfully.');
    }

    /**
     * Publish a single student's result for this class × term.
     */
    public function publishStudent(Request $request, AcademicClass $academic_class, Term $term, StudentResult $student_result): RedirectResponse
    {
        $this->authorize('create', Score::class);

        if ($student_result->is_published) {
            return back()->with('success', 'Result is already published.');
        }

        if (empty($student_result->teacher_remarks)) {
            return back()->withErrors(['publish' => 'A teacher comment is required before publishing.']);
        }

        if (empty($student_result->division_head_remarks)) {
            $headTitle = $academic_class->arm?->schoolClass?->division?->head_title ?? 'Division head';
            return back()->withErrors(['publish' => "{$headTitle} remark is required before publishing."]);
        }

        $academic_class->load(['session']);

        $student_result->publish(
            className:   $academic_class->name,
            termName:    $term->name,
            sessionName: $academic_class->session?->name ?? '',
        );

        return back()->with('success', 'Result published successfully.');
    }

    /**
     * Save all class teacher comments for the term in bulk.
     * Only the class teacher (academic_class->teacher_id === auth user) may do this.
     */
    public function saveAllComments(Request $request, AcademicClass $academic_class, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        abort_if(
            (int) Auth::id() !== (int) $academic_class->teacher_id,
            403,
            'Only the class teacher can add comments.'
        );

        $data = $request->validate([
            'comments'   => ['required', 'array'],
            'comments.*' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['comments'] as $studentUuid => $remark) {
            $student = AcademicStudent::where('uuid', $studentUuid)->first();
            if (! $student) {
                continue;
            }
            StudentResult::where('term_id', $term->id)
                ->where('academic_student_id', $student->id)
                ->where('is_published', false)
                ->update(['teacher_remarks' => $remark ?: null]);
        }

        return back()->with('success', 'All comments saved.');
    }

    /**
     * Save all division head remarks for the term in bulk.
     * Only the division head for this class's division × session may do this.
     */
    public function divisionHeadComments(Request $request, AcademicClass $academic_class, Term $term): RedirectResponse
    {
        $this->authorize('create', Score::class);

        $division = $academic_class->arm?->schoolClass?->division;
        $divisionHead = $division
            ? DivisionHead::where('division_id', $division->id)
                ->where('academic_session_id', $academic_class->academic_session_id)
                ->first()
            : null;

        abort_unless(
            $divisionHead && (int) $divisionHead->user_id === (int) Auth::id(),
            403,
            'Only the division head can add these remarks.'
        );

        $data = $request->validate([
            'comments'   => ['required', 'array'],
            'comments.*' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['comments'] as $studentUuid => $remark) {
            $student = AcademicStudent::where('uuid', $studentUuid)->first();
            if (! $student) {
                continue;
            }
            StudentResult::where('term_id', $term->id)
                ->where('academic_student_id', $student->id)
                ->where('is_published', false)
                ->update(['division_head_remarks' => $remark ?: null]);
        }

        return back()->with('success', 'Division head remarks saved.');
    }

    /**
     * Display the report card for a single student using the Blade PDF template.
     */
    public function reportCard(Request $request, AcademicClass $academic_class, Term $term, StudentResult $student_result): \Illuminate\Http\Response
    {
        $this->authorize('viewAny', Score::class);

        $html = view('school.report-card-pdf', $student_result->buildViewData())->render();

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Stream a PDF download of the report card.
     */
    public function downloadReportCard(Request $request, AcademicClass $academic_class, Term $term, StudentResult $student_result): \Illuminate\Http\Response
    {
        $this->authorize('viewAny', Score::class);

        abort_unless($student_result->is_published, 403, 'This result has not been published yet.');

        return response($student_result->generateReportCard(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $student_result->reportCardFilename() . '"',
        ]);
    }
}
