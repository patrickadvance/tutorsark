<?php

namespace App\Modules\School\SubjectManagement\Http\Requests;

use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $subjectId = $this->route('subject')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                // Disallow duplicate names within this school's own subjects
                Rule::unique('subjects', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($subjectId),
                // Disallow clashing with a system catalog subject name
                Rule::unique('subjects', 'name')
                    ->where('is_system', true)
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:10',
                // Disallow duplicate codes within this school's own subjects
                Rule::unique('subjects', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($subjectId),
                // Disallow clashing with a system catalog subject code
                Rule::unique('subjects', 'code')
                    ->where('is_system', true)
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'type'        => ['required', 'string', Rule::in(Subject::types())],
            'is_active'   => ['boolean'],
        ];
    }
}
