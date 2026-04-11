<?php

namespace App\Modules\School\ResultManagement\Http\Requests;

use App\Modules\School\ResultManagement\Models\ScoreType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScoreTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $scoreType       = $this->route('score_type');
        $academicClassId = $scoreType?->academic_class_id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('score_types', 'code')
                    ->where('academic_class_id', $academicClassId)
                    ->whereNull('deleted_at')
                    ->ignore($scoreType?->id),
            ],
            'max_score' => [
                'required',
                'numeric',
                'min:1',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($academicClassId, $scoreType) {
                    $usedScore = ScoreType::where('academic_class_id', $academicClassId)
                        ->where('is_active', true)
                        ->where('id', '!=', $scoreType?->id)
                        ->sum('max_score');
                    if (($usedScore + (float) $value) > 100) {
                        $remaining = max(0, 100 - $usedScore);
                        $fail("Total max score would exceed 100. Only {$remaining} marks remaining.");
                    }
                },
            ],
            'position'  => ['integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }
}
