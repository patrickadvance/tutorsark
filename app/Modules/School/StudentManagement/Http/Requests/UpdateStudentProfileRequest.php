<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use App\Modules\School\StudentManagement\Enums\Gender;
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
            'student_no' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('student_profiles')
                    ->where('school_id', tenant('id'))
                    ->ignore($student?->id)
                    ->whereNull('deleted_at'),
            ],
            'gender'        => ['nullable', Rule::in(Gender::values())],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'admission_date' => ['nullable', 'date'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ];
    }
}
