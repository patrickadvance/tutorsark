<?php

namespace App\Modules\School\SessionManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sessionId       = $this->route('session')?->id;
        $multipleAllowed = (bool) config('school.multiple_academic_sessions', false);

        $rules = [
            'name'        => [
                'required',
                'string',
                'max:255',
                Rule::unique('academic_sessions', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($sessionId),
            ],
            'year'        => ['required', 'integer', 'min:2000', 'max:2100'],
            'description'         => ['nullable', 'string', 'max:1000'],
            'max_terms'           => ['required', 'integer', 'min:1', 'max:10'],
            'admission_opens_at'  => ['nullable', 'date'],
            'admission_closes_at' => ['nullable', 'date', 'after_or_equal:admission_opens_at'],
        ];

        if ($multipleAllowed) {
            $rules['batch'] = [
                'required',
                'string',
                'regex:/^[A-Z]$/',
                Rule::unique('academic_sessions', 'batch')
                    ->where('school_id', tenant('id'))
                    ->where('year', $this->input('year'))
                    ->whereNull('deleted_at')
                    ->ignore($sessionId),
            ];
        } else {
            $rules['year'][] = Rule::unique('academic_sessions', 'year')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
                ->ignore($sessionId);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'The session name is required.',
            'name.unique'        => 'An academic session with this name already exists.',
            'year.unique'        => 'An academic session for this year already exists.',
            'batch.required'     => 'The batch letter is required.',
            'batch.regex'        => 'The batch must be a single uppercase letter (A–Z).',
            'batch.unique'       => 'A session with this year and batch already exists.',
            'max_terms.required' => 'The maximum number of terms is required.',
            'max_terms.min'      => 'There must be at least 1 term allowed.',
            'max_terms.max'      => 'The maximum number of terms cannot exceed 10.',
            'admission_closes_at.after_or_equal' => 'The admission close date must be on or after the open date.',
        ];
    }
}
