<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAcademicStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrolled_at' => ['nullable', 'date'],
            'notes'       => ['nullable', 'string', 'max:2000'],
        ];
    }
}
