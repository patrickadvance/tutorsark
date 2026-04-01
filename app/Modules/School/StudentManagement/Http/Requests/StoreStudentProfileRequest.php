<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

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
            'admission_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('student_profiles')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'admission_date' => ['required', 'date'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ];
    }
}
