<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use App\Modules\School\StudentManagement\Enums\GuardianRelationship;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guardian_id'  => ['required', 'exists:users,id'],
            'relationship' => ['required', Rule::in(GuardianRelationship::values())],
            'is_primary'   => ['boolean'],
            'notes'        => ['nullable', 'string', 'max:2000'],
        ];
    }
}
