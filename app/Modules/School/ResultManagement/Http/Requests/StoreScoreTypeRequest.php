<?php

namespace App\Modules\School\ResultManagement\Http\Requests;

use App\Modules\School\ResultManagement\Models\ScoreType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScoreTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $academicClassId = $this->route('academic_class')?->id;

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
                    ->whereNull('deleted_at'),
            ],
            'max_score' => [
                'required',
                'numeric',
                'min:1',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($academicClassId) {
                    $usedScore = ScoreType::where('academic_class_id', $academicClassId)->where('is_active', true)->sum('max_score');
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
