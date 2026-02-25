<?php

namespace App\Modules\School\SessionManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAcademicSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sessionId = $this->route('session')?->id;

        return [
            'name'        => ['required', 'string', 'max:255', "unique:academic_sessions,name,{$sessionId}"],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_current'  => ['nullable', 'boolean'],
            'max_terms'   => ['required', 'integer', 'min:1', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'The session name is required.',
            'name.unique'        => 'An academic session with this name already exists.',
            'max_terms.required' => 'The maximum number of terms is required.',
            'max_terms.min'      => 'There must be at least 1 term allowed.',
            'max_terms.max'      => 'The maximum number of terms cannot exceed 10.',
        ];
    }
}
