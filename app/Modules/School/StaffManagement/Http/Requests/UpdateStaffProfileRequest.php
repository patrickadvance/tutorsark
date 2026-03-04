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
        return [
            'employment_type' => ['required', Rule::in(EmploymentType::values())],
            'probation_ends_at' => ['nullable', 'date'],
        ];
    }
}
