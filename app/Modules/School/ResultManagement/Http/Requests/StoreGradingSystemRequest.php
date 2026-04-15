<?php

namespace App\Modules\School\ResultManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradingSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('grading_systems', 'name')
                    ->where('is_system', true)
                    ->whereNull('deleted_at'),
                Rule::unique('grading_systems', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['boolean'],
        ];
    }
}
