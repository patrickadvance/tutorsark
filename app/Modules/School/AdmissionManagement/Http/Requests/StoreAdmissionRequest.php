<?php

namespace App\Modules\School\AdmissionManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'notes'               => ['nullable', 'string', 'max:2000'],
            'acceptance_deadline' => ['nullable', 'date', 'after:today'],
            'academic_class_id'   => ['required', 'integer', 'exists:academic_classes,id'],
        ];
    }
}
