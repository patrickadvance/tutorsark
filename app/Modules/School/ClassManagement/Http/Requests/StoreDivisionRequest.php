<?php

namespace App\Modules\School\ClassManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDivisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper($this->code)]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('divisions', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'size:3',
                'alpha',
                Rule::unique('divisions', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'head_title'  => ['nullable', 'string', 'max:100'],
            'order'       => [
                'required',
                'integer',
                'min:1',
                Rule::unique('divisions', 'order')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The division name is required.',
            'name.unique'   => 'A division with this name already exists.',
            'code.required' => 'The division code is required.',
            'code.unique'   => 'A division with this code already exists.',
            'order.required' => 'The display order is required.',
            'order.min'      => 'The display order must be at least 1.',
            'order.unique'   => 'Another division already uses this display order.',
        ];
    }
}
