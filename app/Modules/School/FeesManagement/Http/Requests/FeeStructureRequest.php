<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fee_type_id'         => [
                'required', 'integer',
                Rule::exists('fee_types', 'id')->where('school_id', tenant('id')),
                Rule::unique('fee_structures')
                    ->where('school_id', tenant('id'))
                    ->where('academic_session_id', $this->academic_session_id)
                    ->where('term_id', $this->term_id)
                    ->where('school_class_id', $this->school_class_id)
                    ->whereNull('deleted_at'),
            ],
            'academic_session_id' => ['required', 'integer', Rule::exists('academic_sessions', 'id')->where('school_id', tenant('id'))],
            'term_id'             => ['required', 'integer', Rule::exists('terms', 'id')],
            'school_class_id'     => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', tenant('id'))],
            'amount'              => ['required', 'numeric', 'min:0'],
            'description'         => ['nullable', 'string', 'max:1000'],
            'is_optional'         => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'fee_type_id.required'         => 'Please select a fee type.',
            'fee_type_id.unique'           => 'A fee structure for this fee type already exists for this session, term, and class.',
            'academic_session_id.required' => 'Please select an academic session.',
            'term_id.required'             => 'Please select a term.',
            'school_class_id.required'     => 'Please select a class.',
            'amount.required'              => 'An amount is required.',
            'amount.numeric'               => 'Amount must be a number.',
            'amount.min'                   => 'Amount cannot be negative.',
        ];
    }
}
