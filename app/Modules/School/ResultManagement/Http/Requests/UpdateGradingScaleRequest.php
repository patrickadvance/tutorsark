<?php

namespace App\Modules\School\ResultManagement\Http\Requests;

use App\Modules\School\ResultManagement\Models\GradingScale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradingScaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $gradingSystemId = $this->route('grading_system')?->id;
        $gradingScaleId  = $this->route('grading_scale')?->id;

        return [
            'grade' => [
                'required',
                'string',
                'max:10',
                Rule::unique('grading_scales', 'grade')
                    ->where('grading_system_id', $gradingSystemId)
                    ->whereNull('deleted_at')
                    ->ignore($gradingScaleId),
            ],
            'min_score'   => ['required', 'numeric', 'min:0', 'max:100'],
            'max_score'   => ['required', 'numeric', 'min:0', 'max:100', 'gte:min_score'],
            'grade_point' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'remark'      => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->hasAny(['min_score', 'max_score'])) {
                return;
            }

            $gradingSystemId = $this->route('grading_system')?->id;
            $gradingScaleId  = $this->route('grading_scale')?->id;
            $min             = (float) $this->input('min_score');
            $max             = (float) $this->input('max_score');

            $collision = GradingScale::query()
                ->where('grading_system_id', $gradingSystemId)
                ->whereNull('deleted_at')
                ->where('id', '!=', $gradingScaleId)
                ->where('min_score', '<=', $max)
                ->where('max_score', '>=', $min)
                ->exists();

            if ($collision) {
                $validator->errors()->add('min_score', 'This score range overlaps with an existing grade scale.');
            }
        });
    }
}
