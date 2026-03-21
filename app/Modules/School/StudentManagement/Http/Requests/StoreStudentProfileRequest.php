<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use App\Modules\School\StudentManagement\Enums\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'exists:users,id',
                Rule::unique('student_profiles')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'student_no' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('student_profiles')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'gender'        => ['nullable', Rule::in(Gender::values())],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'admission_date' => ['nullable', 'date'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ];
    }
}
