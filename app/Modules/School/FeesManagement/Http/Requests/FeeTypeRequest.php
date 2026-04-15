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
        /** @var \App\Modules\School\FeesManagement\Models\FeeType|null $existing */
        $existing   = $this->route('fee_type');
        $feeTypeId  = $existing?->id;

        // Only enforce system-catalog clash if the value is actually changing
        $nameChanging = ! $existing || $existing->name !== $this->input('name');
        $codeChanging = ! $existing || $existing->code !== $this->input('code');

        $nameRules = [
            'required',
            'string',
            'max:255',
            // Disallow duplicate names within this school's own fee types
            Rule::unique('fee_types', 'name')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
                ->ignore($feeTypeId),
        ];

        if ($nameChanging) {
            // Disallow clashing with a system catalog fee type name
            $nameRules[] = Rule::unique('fee_types', 'name')
                ->where('is_system', true)
                ->whereNull('deleted_at');
        }

        $codeRules = [
            'required',
            'string',
            'max:20',
            'regex:/^[A-Z0-9_-]+$/',
            // Disallow duplicate codes within this school's own fee types
            Rule::unique('fee_types', 'code')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
                ->ignore($feeTypeId),
        ];

        if ($codeChanging) {
            // Disallow clashing with a system catalog fee type code
            $codeRules[] = Rule::unique('fee_types', 'code')
                ->where('is_system', true)
                ->whereNull('deleted_at');
        }

        return [
            'name'        => $nameRules,
            'code'        => $codeRules,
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
