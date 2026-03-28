<?php

namespace App\Modules\School\ResultManagement\Http\Requests;

use App\Modules\School\ResultManagement\Models\Score;
use Illuminate\Foundation\Http\FormRequest;

class SyncScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Score::class);
    }

    public function rules(): array
    {
        return [
            'scores'                       => ['required', 'array'],
            'scores.*.academic_student_id' => ['required', 'integer', 'exists:academic_students,id'],
            'scores.*.score_type_id'       => ['required', 'integer', 'exists:score_types,id'],
            'scores.*.score'               => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
