<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentCommunicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo(StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS->value);
    }

    public function rules(): array
    {
        return [
            'type'                    => ['required', Rule::in(['note', 'achievement', 'concern', 'incident', 'reminder'])],
            'body'                    => ['required', 'string', 'max:2000'],
            'requires_acknowledgment' => ['boolean'],
        ];
    }
}
