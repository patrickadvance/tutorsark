<?php

namespace App\Modules\School\ResultManagement\Concerns;

use App\Modules\School\ClassManagement\Models\DivisionHead;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;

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
            'academicStudent.user',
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
                'name'    => $school?->name,
                'address' => $school?->address,
                'phone'   => $school?->phone,
                'email'   => $school?->email,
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
                'uuid' => $academicStudent->uuid,
                'name' => $academicStudent->user?->name ?? '—',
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
        ];
    }
}
