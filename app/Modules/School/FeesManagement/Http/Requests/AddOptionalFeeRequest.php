<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddOptionalFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_student_uuid' => [
                'required',
                'string',
                Rule::exists('academic_students', 'uuid'),
            ],
            'fee_structure_uuid' => [
                'required',
                'string',
                Rule::exists('fee_structures', 'uuid')->where('is_optional', true),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'academic_student_uuid.required' => 'Please select a student.',
            'academic_student_uuid.exists'   => 'The selected student does not exist.',
            'fee_structure_uuid.required'    => 'Please select an optional fee.',
            'fee_structure_uuid.exists'      => 'The selected fee is not a valid optional fee.',
        ];
    }
}
