<?php

namespace App\Modules\School\AdmissionManagement\Http\Requests;

use App\Enums\GuardianRelationship;
use App\Enums\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdmissionApplicationRequest extends FormRequest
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
            'email'                  => ['required', 'email', 'max:255'],
            'phone'                  => ['required', 'string', 'max:30'],
            'gender'                 => ['required', Rule::in(Gender::values())],
            'date_of_birth'          => ['required', 'date', 'before:today'],
            'nationality'            => ['required', 'string', 'max:100'],
            'class_id'               => ['required', 'exists:school_classes,id'],
            'academic_session_id'    => ['required', 'exists:academic_sessions,id'],
            'guardian_name'          => ['required', 'string', 'max:150'],
            'guardian_relationship'  => ['required', Rule::in(GuardianRelationship::values())],
            'guardian_phone'         => ['required', 'string', 'max:30'],
            'guardian_email'         => ['nullable', 'email', 'max:255'],
            'address'                => ['required', 'string', 'max:1000'],
            // Previous school — optional
            'previous_school_name'   => ['nullable', 'string', 'max:255'],
            'previous_class'         => ['nullable', 'string', 'max:100'],
            'previous_school_address' => ['nullable', 'string', 'max:1000'],
            'notes'                  => ['nullable', 'string', 'max:2000'],
            // Documents — optional array of files keyed by requirement UUID
            'document_files'         => ['nullable', 'array'],
            'document_files.*'       => ['nullable', 'array'],
            'document_files.*.*'     => ['nullable', 'file', 'max:20480'],
        ];
    }
}
