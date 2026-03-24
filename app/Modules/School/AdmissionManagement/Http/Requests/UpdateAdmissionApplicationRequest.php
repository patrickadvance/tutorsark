<?php

namespace App\Modules\School\AdmissionManagement\Http\Requests;

use App\Enums\GuardianRelationship;
use App\Enums\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name'             => ['required', 'string', 'max:100'],
            'last_name'              => ['required', 'string', 'max:100'],
            'email'                  => ['nullable', 'email', 'max:255'],
            'phone'                  => ['nullable', 'string', 'max:30'],
            'gender'                 => ['nullable', Rule::in(Gender::values())],
            'date_of_birth'          => ['nullable', 'date', 'before:today'],
            'nationality'            => ['nullable', 'string', 'max:100'],
            'class_id'               => ['nullable', 'exists:school_classes,id'],
            'academic_session_id'    => ['nullable', 'exists:academic_sessions,id'],
            'guardian_name'          => ['nullable', 'string', 'max:150'],
            'guardian_relationship'  => ['nullable', Rule::in(GuardianRelationship::values())],
            'guardian_phone'         => ['nullable', 'string', 'max:30'],
            'guardian_email'         => ['nullable', 'email', 'max:255'],
            'address'                => ['nullable', 'string', 'max:1000'],
            'notes'                  => ['nullable', 'string', 'max:2000'],
        ];
    }
}
