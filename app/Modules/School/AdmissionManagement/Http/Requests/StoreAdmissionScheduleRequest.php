<?php

namespace App\Modules\School\AdmissionManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreAdmissionScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('name') && ! $this->filled('slug')) {
            $this->merge(['slug' => Str::slug($this->name)]);
        }
    }

    public function rules(): array
    {
        $schedule = $this->route('schedule');
        $schoolId = tenancy()->tenant->getKey();

        return [
            'name'                      => ['required', 'string', 'max:255'],
            'slug'                      => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('admission_schedules')->where('school_id', $schoolId)
                    ->ignore($schedule?->id),
            ],
            'description'               => ['nullable', 'string', 'max:2000'],
            'academic_session_id'       => ['required', 'exists:academic_sessions,id'],
            'opens_at'                  => ['required', 'date'],
            'closes_at'                 => ['nullable', 'date', 'after:opens_at'],
            'capacity'                  => ['nullable', 'integer', 'min:1'],
            'requires_payment'          => ['boolean'],
            'application_fee'           => ['required_if:requires_payment,true', 'nullable', 'numeric', 'min:0.01'],
            'bank_account_id'           => ['required_if:requires_payment,true', 'nullable', 'exists:bank_accounts,id'],
            'fee_payment_instructions'  => ['nullable', 'string', 'max:5000'],
            'is_active'                 => ['boolean'],
        ];
    }
}
