<?php

namespace App\Modules\School\StaffManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('departments')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
            ],
            'code' => ['required', 'string', 'size:3', 'alpha', 'uppercase', Rule::unique('departments')->where('school_id', tenant('id'))->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
