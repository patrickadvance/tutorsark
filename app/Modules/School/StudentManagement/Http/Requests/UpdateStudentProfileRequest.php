<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'admission_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('student_profiles')
                    ->where('school_id', tenant('id'))
                    ->ignore($student?->id)
                    ->whereNull('deleted_at'),
            ],
            'admission_date' => ['required', 'date'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ];
    }
}
