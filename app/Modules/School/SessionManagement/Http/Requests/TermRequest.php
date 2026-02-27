<?php

namespace App\Modules\School\SessionManagement\Http\Requests;

use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $termId = $this->termId();

        return [
            'academic_session_id' => [
                'required',
                'integer',
                'exists:academic_sessions,id',
                function (string $attribute, mixed $value, Closure $fail) use ($termId) {
                    $session = AcademicSession::find($value);
                    $count   = $session->terms()
                        ->when($termId, fn ($q) => $q->where('id', '!=', $termId))
                        ->count();

                    if ($count >= $session->max_terms) {
                        $fail("This session has reached its maximum of {$session->max_terms} term(s).");
                    }
                },
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('terms')
                    ->where('academic_session_id', $this->academic_session_id)
                    ->whereNull('deleted_at')
                    ->ignore($termId),
            ],
            'start_date' => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail) use ($termId) {
                    $prev = Term::where('academic_session_id', $this->academic_session_id)
                        ->when($termId, fn ($q) => $q->where('id', '!=', $termId))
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

    /**
     * Append the derived status to the validated payload.
     * Overriding validated() is the correct way to inject computed fields that
     * have no corresponding validation rule.
     */
    public function validated($key = null, $default = null): array
    {
        return array_merge(parent::validated($key, $default), [
            'status' => Term::deriveStatusFromDates($this->start_date, $this->end_date)->value,
        ]);
    }

    /**
     * The ID of the term being updated, or null when creating.
     * Memoised so the route parameter is read only once.
     */
    protected function termId(): ?int
    {
        return once(fn () => $this->route('term')?->id);
    }
}

