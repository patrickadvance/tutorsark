<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateStudentFeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_class_id' => [
                'required',
                'string',
                Rule::exists('academic_classes', 'uuid'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'academic_class_id.required' => 'Please select an academic class.',
            'academic_class_id.exists'   => 'The selected academic class does not exist.',
        ];
    }
}
