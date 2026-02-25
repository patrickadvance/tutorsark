<?php

namespace App\Modules\School\SessionManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Modules\School\SessionManagement\Models\Term;
use Closure;

class UpdateTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $termId    = $this->route('term')?->id;
        $sessionId = $this->academic_session_id ?? $this->route('term')?->academic_session_id;

        return [
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'name'                => [
                'required',
                'string',
                'max:100',
                Rule::unique('terms')
                    ->where('academic_session_id', $sessionId)
                    ->ignore($termId),
            ],
            'start_date'  => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail) use ($sessionId, $termId) {
                    $prev = Term::where('academic_session_id', $sessionId)
                        ->where('id', '!=', $termId)
                        ->where('start_date', '<', $value)
                        ->orderByDesc('start_date')
                        ->first();

                    if ($prev && $value <= $prev->end_date->format('Y-m-d')) {
                        $fail("The start date must be after the previous term's end date ({$prev->end_date->format('d M Y')}).");
                    }
                },
            ],
            'end_date'    => ['required', 'date', 'after:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_current'  => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'academic_session_id.required' => 'Please select an academic session.',
            'academic_session_id.exists'   => 'The selected academic session does not exist.',
            'name.required'                => 'The term name is required.',
            'name.unique'                  => 'This term already exists in the selected session.',
            'start_date.required'          => 'The start date is required.',
            'end_date.required'            => 'The end date is required.',
            'end_date.after'               => 'The end date must be after the start date.',
        ];
    }
}
