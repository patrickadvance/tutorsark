<?php

namespace App\Modules\School\ClassManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDivisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $divisionId = $this->route('division')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('divisions', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($divisionId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'head_title'  => ['nullable', 'string', 'max:100'],
            'order'       => [
                'required',
                'integer',
                'min:1',
                Rule::unique('divisions', 'order')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($divisionId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The division name is required.',
            'name.unique'   => 'A division with this name already exists.',
            'order.required' => 'The display order is required.',
            'order.min'      => 'The display order must be at least 1.',
            'order.unique'   => 'Another division already uses this display order.',
        ];
    }
}
