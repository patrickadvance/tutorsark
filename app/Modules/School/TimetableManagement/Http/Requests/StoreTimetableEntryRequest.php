<?php

namespace App\Modules\School\TimetableManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTimetableEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_uuid'              => ['required', 'string', 'exists:periods,uuid'],
            'day_of_week'              => ['required', 'integer', 'between:1,7'],
            'subject_allocation_uuid'  => ['nullable', 'string', 'exists:subject_allocations,uuid'],
            'class_room_uuid'          => ['nullable', 'string', 'exists:class_rooms,uuid'],
            'notes'                    => ['nullable', 'string', 'max:500'],
        ];
    }
}
