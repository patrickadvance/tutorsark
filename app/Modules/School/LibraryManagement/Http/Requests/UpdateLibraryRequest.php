<?php

namespace App\Modules\School\LibraryManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLibraryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'               => ['required', 'string', 'max:255'],
            'location'           => ['nullable', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:2000'],
            'manager_id'         => ['nullable', 'integer', 'exists:staff_profiles,id'],
            'fine_per_day'       => ['required', 'numeric', 'min:0'],
            'grace_period_days'  => ['required', 'integer', 'min:0', 'max:30'],
            'max_books_student'  => ['required', 'integer', 'min:1', 'max:20'],
            'max_books_staff'    => ['required', 'integer', 'min:1', 'max:20'],
            'is_active'          => ['boolean'],
        ];
    }
}
