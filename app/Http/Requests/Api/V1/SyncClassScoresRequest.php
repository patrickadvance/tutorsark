<?php

namespace App\Http\Requests\Api\V1;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\Score;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Batch score entry for a class × subject × term. Pupils and score types must belong to
 * the route's class in the current school.
 */
class SyncClassScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Score::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var AcademicClass $academicClass */
        $academicClass = $this->route('academicClass');

        return [
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.pupil_id' => [
                'required',
                'integer',
                Rule::exists('academic_students', 'id')
                    ->where('school_id', tenant('id'))
                    ->where('academic_class_id', $academicClass->id)
                    ->whereNull('deleted_at'),
            ],
            'scores.*.score_type_id' => [
                'required',
                'integer',
                Rule::exists('score_types', 'id')
                    ->where('school_id', tenant('id'))
                    ->where('academic_class_id', $academicClass->id),
            ],
            'scores.*.score' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Entries in the shape SyncScores expects.
     *
     * @return list<array{academic_student_id: int, score_type_id: int, score: mixed}>
     */
    public function scoreEntries(): array
    {
        return array_map(fn (array $entry): array => [
            'academic_student_id' => $entry['pupil_id'],
            'score_type_id' => $entry['score_type_id'],
            'score' => $entry['score'] ?? null,
        ], $this->validated('scores'));
    }
}
