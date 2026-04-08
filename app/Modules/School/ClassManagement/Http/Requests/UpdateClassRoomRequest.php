<?php

namespace App\Modules\School\ClassManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $roomId = $this->route('class_room')?->id;

        return [
            'name'        => ['required', 'string', 'max:255'],
            'code'        => [
                'required',
                'string',
                'max:20',
                Rule::unique('class_rooms', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($roomId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'location'    => ['nullable', 'string', 'max:255'],
            'capacity'    => ['nullable', 'integer', 'min:0', 'max:' . config('school.max_students_per_class', 30)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The classroom name is required.',
            'code.required' => 'The classroom code is required.',
            'code.unique'   => 'A classroom with this code already exists.',
        ];
    }
}
