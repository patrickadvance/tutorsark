<?php

namespace App\Modules\School\SubjectManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $academicClassId = $this->route('academic_class')?->id;

        return [
            'subject_id' => [
                'required',
                'integer',
                // Accept both system catalog subjects (school_id = null) and the school's own custom subjects
                Rule::exists('subjects', 'id')->where(function ($query) {
                    $query->where('is_system', true)
                          ->orWhere('school_id', tenant('id'));
                }),
                Rule::unique('subject_allocations', 'subject_id')
                    ->where('academic_class_id', $academicClassId),
            ],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'subject_id.unique' => 'This subject is already allocated to this class for the selected term.',
        ];
    }
}
