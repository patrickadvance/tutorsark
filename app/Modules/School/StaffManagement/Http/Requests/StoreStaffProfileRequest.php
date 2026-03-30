<?php

namespace App\Modules\School\StaffManagement\Http\Requests;

use App\Modules\School\StaffManagement\Enums\EmploymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required', 
                'exists:users,id', 
                Rule::unique('staff_profiles')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
            ],
            'staff_number' => [
                'required', 
                'string', 
                'max:50', 
                Rule::unique('staff_profiles')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
            ],
            'employment_type' => ['required', Rule::in(EmploymentType::values())],
            'primary_department_id' => ['required', 'exists:departments,id'],
            'date_employed' => ['required', 'date'],
            'probation_ends_at' => ['nullable', 'date', 'after_or_equal:date_employed'],
        ];
    }
}
