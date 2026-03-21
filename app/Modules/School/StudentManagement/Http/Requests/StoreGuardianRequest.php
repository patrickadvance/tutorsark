<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use App\Modules\School\StudentManagement\Enums\GuardianRelationship;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var StudentProfile $student */
        $student = $this->route('student');

        return [
            'guardian_id'  => [
                'required',
                'exists:users,id',
                // Same user can't be added as guardian for this student more than once
                Rule::unique('guardians')
                    ->where('student_id', $student->user_id)
                    ->whereNull('deleted_at'),
            ],
            'relationship' => ['required', Rule::in(GuardianRelationship::values())],
            'is_primary'   => ['boolean'],
            'notes'        => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'guardian_id.unique' => 'This user is already a guardian for this student.',
        ];
    }
}
