<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Imports\ScoreImport;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class ImportScores
{
    public function handle(
        UploadedFile $file,
        AcademicClass $academic_class,
        Subject $subject,
        Term $term,
        User $user,
    ): void {
        // Score types keyed by code for fast lookup
        $scoreTypes = ScoreType::where('academic_class_id', $academic_class->id)
            ->where('is_active', true)
            ->orderBy('position')
            ->get()
            ->keyBy('code');

        // Enrolled students keyed by UUID for fast lookup
        $students = AcademicStudent::where('academic_class_id', $academic_class->id)
            ->where('status', EnrollmentStatus::ENROLLED)
            ->get()
            ->keyBy('uuid');

        // Read first sheet as raw 2D array
        $sheets = Excel::toArray(new ScoreImport(), $file);
        $rows   = $sheets[0] ?? [];

        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file has no data rows.',
            ]);
        }

        // Find the heading row dynamically — search for the 'Student Name' sentinel
        // in column B (index 1). This skips the info block rows (banner, class/session, etc.)
        // regardless of how many info rows the template contains.
        $headings = null;
        while (! empty($rows)) {
            $candidate = array_shift($rows);
            if (isset($candidate[1]) && strtolower(trim((string) ($candidate[1] ?? ''))) === 'student name') {
                $headings = $candidate;
                break;
            }
        }

        if ($headings === null) {
            throw ValidationException::withMessages([
                'file' => 'Could not find the header row. Please use the downloaded template without modifying column headers.',
            ]);
        }

        $colToScoreType = [];

        foreach ($headings as $idx => $heading) {
            if ($idx <= 1 || $heading === null || $heading === '') {
                continue;
            }
            // Strip " (max: X)" suffix to get the code
            $code = strtoupper(trim((string) preg_replace('/\s*\(.*\)/', '', (string) $heading)));
            if ($code !== '' && $scoreTypes->has($code)) {
                $colToScoreType[$idx] = $scoreTypes->get($code);
            }
        }

        if (empty($colToScoreType)) {
            throw ValidationException::withMessages([
                'file' => 'No recognisable score-type columns found. Please use the downloaded template.',
            ]);
        }

        // Validate all rows before writing — collect up to 5 errors
        $errors = [];
        foreach ($rows as $rowIdx => $row) {
            foreach ($colToScoreType as $colIdx => $scoreType) {
                $raw = isset($row[$colIdx]) && $row[$colIdx] !== null && $row[$colIdx] !== ''
                    ? (string) $row[$colIdx]
                    : null;
                if ($raw === null) {
                    continue;
                }
                if (! is_numeric($raw)) {
                    $errors[] = "Row " . ($rowIdx + 2) . ": {$scoreType->name} value '{$raw}' is not a number.";
                } elseif ((float) $raw < 0) {
                    $errors[] = "Row " . ($rowIdx + 2) . ": {$scoreType->name} score cannot be negative.";
                } elseif ((float) $raw > (float) $scoreType->max_score) {
                    $errors[] = "Row " . ($rowIdx + 2) . ": {$scoreType->name} score {$raw} exceeds max {$scoreType->max_score}.";
                }
                if (count($errors) >= 5) {
                    break 2;
                }
            }
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages(['file' => implode(' | ', $errors)]);
        }

        DB::transaction(function () use ($rows, $students, $colToScoreType, $term, $subject, $user) {
            foreach ($rows as $row) {
                $uuid = trim((string) ($row[0] ?? ''));
                if ($uuid === '') {
                    continue;
                }

                $student = $students->get($uuid);
                if (! $student) {
                    continue; // silently skip unrecognised UUIDs
                }

                foreach ($colToScoreType as $colIdx => $scoreType) {
                    $value = isset($row[$colIdx]) && $row[$colIdx] !== null && $row[$colIdx] !== ''
                        ? (string) $row[$colIdx]
                        : null;

                    if ($value === null) {
                        Score::where('academic_student_id', $student->id)
                            ->where('subject_id', $subject->id)
                            ->where('score_type_id', $scoreType->id)
                            ->where('term_id', $term->id)
                            ->delete();
                    } else {
                        Score::updateOrCreate(
                            [
                                'academic_student_id' => $student->id,
                                'subject_id'          => $subject->id,
                                'score_type_id'       => $scoreType->id,
                                'term_id'             => $term->id,
                            ],
                            [
                                'score'       => (float) $value,
                                'recorded_by' => $user->id,
                            ]
                        );
                    }
                }
            }
        });
    }
}
