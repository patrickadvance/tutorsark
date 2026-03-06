<?php

namespace App\Modules\School\StaffManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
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
                ->ignore($this->route('department')),
            ],
            // Code cannot be changed after creation
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
