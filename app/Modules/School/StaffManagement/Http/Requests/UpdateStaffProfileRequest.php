<?php

namespace App\Modules\School\StaffManagement\Http\Requests;

use App\Modules\School\StaffManagement\Enums\EmploymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffProfileRequest extends FormRequest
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
        /** @var \App\Modules\School\StaffManagement\Models\StaffProfile $staff */
        $staff = $this->route('staff');

        return [
            'staff_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('staff_profiles')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($staff->id),
            ],
            'employment_type'       => ['required', Rule::in(EmploymentType::values())],
            'primary_department_id' => ['nullable', 'exists:departments,id'],
            'probation_ends_at'     => ['nullable', 'date'],
        ];
    }
}
