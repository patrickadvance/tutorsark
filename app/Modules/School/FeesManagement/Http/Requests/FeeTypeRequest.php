<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $feeTypeId = $this->route('fee_type')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('fee_types', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($feeTypeId),
            ],
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('fee_types', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($feeTypeId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The fee type name is required.',
            'name.unique'   => 'A fee type with this name already exists.',
            'code.required' => 'A short code is required.',
            'code.unique'   => 'A fee type with this code already exists.',
            'code.regex'    => 'Code may only contain uppercase letters, numbers, hyphens and underscores.',
        ];
    }
}
