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
                Rule::exists('subjects', 'id')->where('school_id', tenant('id')),
                Rule::unique('subject_allocations', 'subject_id')
                    ->where('academic_class_id', $academicClassId),
            ],
            'teacher_id' => [
                'nullable',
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
