<?php

namespace App\Modules\School\ResultManagement\Concerns;

use App\Enums\MorphAlias;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\DivisionHead;
use App\Modules\School\ResultManagement\Enums\TraitCategory;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\ResultManagement\Models\StudentTrait;
use App\Modules\School\ResultManagement\Models\StudentTraitRating;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;

/**
 * @property AcademicStudent|null                        $academicStudent
 * @property Term|null                                   $term
 * @property string|float                                $total_score
 * @property string|float                                $average_score
 * @property string|float|null                           $grade_point_average
 * @property int|null                                    $class_position
 * @property int|null                                    $class_size
 * @property int|null                                    $total_subjects
 * @property int|null                                    $subjects_passed
 * @property string|null                                 $teacher_remarks
 * @property string|null                                 $division_head_remarks
 * @property bool                                        $is_published
 * @property \Illuminate\Support\Carbon|null             $published_at
 * @property bool                                        $is_promoted
 */
trait HasReportCard
{
    /**
     * Generate the PDF report card and return the raw bytes.
     */
    public function generateReportCard(): string
    {
        $html = view('school.report-card-pdf', $this->buildViewData())->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Convert an avatar URL to a base64 data URI for inline PDF embedding.
     * DomPDF runs with isRemoteEnabled=false, so remote URLs must be inlined.
     */
    private function avatarToBase64(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        try {
            // The stored URL contains a tenant subdomain (e.g. https://tenant.app.test/storage/avatars/file.jpg)
            // asset('storage/') would use the base URL, so str_replace never matches.
            // Instead, extract the path segment after /storage/ and resolve against the public storage root.
            $urlPath      = parse_url($url, PHP_URL_PATH) ?? '';
            $storageSuffix = ltrim(preg_replace('#^/storage/#', '', $urlPath), '/');
            $storagePath  = storage_path('app/public/' . $storageSuffix);

            if (! file_exists($storagePath)) {
                return null;
            }
            $data = file_get_contents($storagePath);
            $mime = mime_content_type($storagePath) ?: 'image/jpeg';
            return 'data:' . $mime . ';base64,' . base64_encode($data);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Return the suggested download filename for this report card.
     */
    public function reportCardFilename(): string
    {
        $this->loadMissing(['academicStudent.user', 'term']);

        $studentName = $this->academicStudent?->user?->name ?? 'student';
        $termName    = $this->term?->name ?? 'term';

        return Str::slug($studentName . '-' . $termName . '-report-card') . '.pdf';
    }

    /**
     * Build the full data array needed to render the report card Blade template.
     */
    public function buildViewData(): array
    {
        $this->load([
            'academicStudent.user.profile',
            'academicStudent.studentProfile',
            'academicStudent.academicClass.session',
            'academicStudent.academicClass.teacher',
            'academicStudent.academicClass.arm.schoolClass.division',
            'academicStudent.academicClass.gradingSystem.scales',
            'term',
        ]);

        $academicStudent = $this->academicStudent;
        $academicClass   = $academicStudent->academicClass;
        $term            = $this->term;
        $school          = tenant();

        $terms = Term::where('academic_session_id', $academicClass->academic_session_id)
            ->orderBy('position')
            ->get();

        $scoreTypes = ScoreType::where('academic_class_id', $academicClass->id)
            ->orderBy('position')
            ->get();

        $subjects = SubjectAllocation::where('academic_class_id', $academicClass->id)
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->sortBy('name')
            ->values();

        $subjectIds = $subjects->pluck('id');

        $subjectResults = SubjectResult::where('term_id', $term->id)
            ->where('academic_student_id', $academicStudent->id)
            ->get()
            ->keyBy('subject_id');

        $scores = Score::where('term_id', $term->id)
            ->where('academic_student_id', $academicStudent->id)
            ->whereIn('subject_id', $subjectIds)
            ->get()
            ->groupBy('subject_id');

        $division = $academicClass->arm?->schoolClass?->division;

        // ── Attendance summary for this student × class × term ─────────────
        $attendanceQuery = Attendance::where('attendable_type', MorphAlias::AcademicStudent->value)
            ->where('attendable_id', $academicStudent->id)
            ->where('contextable_type', MorphAlias::AcademicClass->value)
            ->where('contextable_id', $academicClass->id);

        if ($term->start_date && $term->end_date) {
            $attendanceQuery->whereBetween('date', [
                $term->start_date->toDateString(),
                $term->end_date->toDateString(),
            ]);
        }

        $attendanceRecords = $attendanceQuery->get();

        // Total unique school days attendance was taken for this class during the term
        $totalSessionsQuery = Attendance::where('contextable_type', MorphAlias::AcademicClass->value)
            ->where('contextable_id', $academicClass->id);

        if ($term->start_date && $term->end_date) {
            $totalSessionsQuery->whereBetween('date', [
                $term->start_date->toDateString(),
                $term->end_date->toDateString(),
            ]);
        }

        $totalSessions = $totalSessionsQuery->distinct('date')->count('date');

        $daysPresent = $attendanceRecords->filter(fn ($a) => $a->status === AttendanceStatus::PRESENT)->count();
        $daysLate    = $attendanceRecords->filter(fn ($a) => $a->status === AttendanceStatus::PRESENT && $a->is_late)->count();
        $daysAbsent  = $attendanceRecords->filter(fn ($a) => $a->status === AttendanceStatus::ABSENT)->count();
        $daysExcused = $attendanceRecords->filter(fn ($a) => $a->status === AttendanceStatus::ABSENT && $a->is_excused)->count();

        $attendance = [
            'total_sessions' => $totalSessions,
            'present'        => $daysPresent,
            'absent'         => $daysAbsent,
            'late'           => $daysLate,
            'excused'        => $daysExcused,
            'percentage'     => $totalSessions > 0
                ? round(($daysPresent / $totalSessions) * 100, 1)
                : null,
            'term_start'     => $term->start_date?->format('d M Y'),
            'term_end'       => $term->end_date?->format('d M Y'),
        ];

        $divisionHead = $division
            ? DivisionHead::where('division_id', $division->id)
                ->where('academic_session_id', $academicClass->academic_session_id)
                ->with('user')
                ->first()
            : null;

        $gradingSystem = $academicClass->gradingSystem?->load('scales');

        $subjectBreakdown = $subjects->map(function (Subject $subject) use ($subjectResults, $scores, $scoreTypes) {
            $sr            = $subjectResults->get($subject->id);
            $subjectScores = $scores->get($subject->id, collect());

            $scoreBreakdown = $scoreTypes->mapWithKeys(function (ScoreType $st) use ($subjectScores) {
                $score = $subjectScores->firstWhere('score_type_id', $st->id);

                return [$st->id => $score ? (string) $score->score : null];
            });

            return [
                'subject'        => ['id' => $subject->id, 'name' => $subject->name, 'code' => $subject->code],
                'scores'         => $scoreBreakdown,
                'total_score'    => $sr ? (string) $sr->total_score : null,
                'grade'          => $sr?->grade,
                'grade_point'    => $sr?->grade_point !== null ? (string) $sr->grade_point : null,
                'remark'         => $sr?->remark,
                'class_position' => $sr?->class_position,
                'class_size'     => $sr?->class_size,
            ];
        })->values();

        return [
            'school' => [
                'name'       => $school?->name,
                'address'    => $school?->address,
                'phone'      => $school?->phone,
                'email'      => $school?->email,
                'logo_base64' => $this->avatarToBase64($school?->logo),
            ],
            'academicClass' => [
                'uuid'    => $academicClass->uuid,
                'name'    => $academicClass->name,
                'session' => $academicClass->session ? [
                    'uuid' => $academicClass->session->uuid,
                    'name' => $academicClass->session->name,
                ] : null,
            ],
            'student'    => [
                'uuid'             => $academicStudent->uuid,
                'name'             => $academicStudent->user?->name ?? '—',
                'avatar_base64'    => $this->avatarToBase64($academicStudent->user?->profile?->avatar),
                'admission_number' => $academicStudent->studentProfile?->admission_number ?? null,
                'gender'           => $academicStudent->user?->profile?->gender ?? null,
                'date_of_birth'    => $academicStudent->user?->profile?->date_of_birth
                                        ? $academicStudent->user->profile->date_of_birth->format('d M Y')
                                        : null,
            ],
            'activeTerm' => ['uuid' => $term->uuid, 'name' => $term->name],
            'terms'      => $terms->map(fn (Term $t) => ['uuid' => $t->uuid, 'name' => $t->name]),
            'scoreTypes' => $scoreTypes->map(fn (ScoreType $st) => [
                'id'        => $st->id,
                'code'      => $st->code,
                'name'      => $st->name,
                'max_score' => (string) $st->max_score,
            ]),
            'subjectBreakdown' => $subjectBreakdown,
            'studentResult'    => [
                'total_score'           => (string) $this->total_score,
                'average_score'         => (string) $this->average_score,
                'gpa'                   => $this->grade_point_average !== null ? (string) $this->grade_point_average : null,
                'class_position'        => $this->class_position,
                'class_size'            => $this->class_size,
                'total_subjects'        => $this->total_subjects,
                'subjects_passed'       => $this->subjects_passed,
                'teacher_remarks'       => $this->teacher_remarks,
                'division_head_remarks' => $this->division_head_remarks,
                'is_published'          => $this->is_published,
                'published_at'          => $this->published_at?->toDateString(),
            ],
            'headTitle'        => $division?->head_title ?? 'Head Teacher',
            'divisionHeadName' => $divisionHead?->user?->name,
            'teacherName'      => $academicClass->teacher?->name,
            'gradingSystem'    => $gradingSystem ? [
                'name'   => $gradingSystem->name,
                'scales' => $gradingSystem->scales->map(fn ($s) => [
                    'grade'       => $s->grade,
                    'min_score'   => (string) $s->min_score,
                    'max_score'   => (string) $s->max_score,
                    'grade_point' => $s->grade_point !== null ? (string) $s->grade_point : null,
                    'remark'      => $s->remark,
                ])->values(),
            ] : null,
            'attendance'       => $attendance,
            'isLastTerm'      => $terms->last()?->id === $term->id,
            'isPromoted'      => (bool) $this->is_promoted,
            'nextResumption'  => $terms->firstWhere('position', $term->position + 1)
                                    ?->start_date?->format('d M Y'),
            'traits'           => (function () use ($academicStudent, $term): array {
                $traits = StudentTrait::where('is_active', true)
                    ->orderBy('category')
                    ->orderBy('position')
                    ->get();

                if ($traits->isEmpty()) {
                    return [];
                }

                $ratings = StudentTraitRating::where('academic_student_id', $academicStudent->id)
                    ->where('term_id', $term->id)
                    ->get()
                    ->keyBy('student_trait_id');

                $ratingLabels = [5 => 'Excellent', 4 => 'Very Good', 3 => 'Good', 2 => 'Fair', 1 => 'Poor'];

                return $traits
                    ->groupBy(fn ($t) => $t->category->value)
                    ->map(function ($groupTraits, $catValue) use ($ratings, $ratingLabels) {
                        return $groupTraits->map(fn ($t) => [
                            'name'         => $t->name,
                            'rating'       => $ratings->get($t->id)?->rating,
                            'rating_label' => isset($ratings->get($t->id)?->rating)
                                ? ($ratingLabels[$ratings->get($t->id)->rating] ?? '—')
                                : null,
                        ])->values();
                    })
                    ->mapWithKeys(fn ($items, $cat) => [TraitCategory::from($cat)->label() => $items])
                    ->toArray();
            })(),
        ];
    }
}
