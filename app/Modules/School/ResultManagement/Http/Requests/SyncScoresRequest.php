<?php

namespace App\Modules\School\ResultManagement\Http\Requests;

use App\Modules\School\ResultManagement\Models\Score;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Score::class);
    }

    public function rules(): array
    {
        $academicClassId = $this->route('academic_class')?->id;

        return [
            'scores'                       => ['required', 'array'],
            'scores.*.academic_student_id' => ['required', 'integer', 'exists:academic_students,id'],
            'scores.*.score_type_id'       => [
                'required',
                'integer',
                Rule::exists('score_types', 'id')->where('academic_class_id', $academicClassId),
            ],
            'scores.*.score'               => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
