<?php

namespace App\Modules\School\TimetableManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var \App\Modules\School\ClassManagement\Models\Division $division */
        $division = $this->route('division');

        return [
            'name'       => [
                'required',
                'string',
                'max:100',
                Rule::unique('periods', 'name')->where('division_id', $division->id),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'is_break'   => ['boolean'],
        ];
    }
}
