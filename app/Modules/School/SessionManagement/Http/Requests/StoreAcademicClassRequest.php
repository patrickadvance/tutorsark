<?php

namespace App\Modules\School\SessionManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sessionId = $this->route('session')?->id;

        return [
            'class_arm_id' => [
                'required',
                'integer',
                'exists:class_arms,id',
                Rule::unique('academic_classes')
                    ->where('academic_session_id', $sessionId)
                    ->whereNull('deleted_at'),
            ],
            'class_room_id' => [
                'required',
                'integer',
                'exists:class_rooms,id',
                Rule::unique('academic_classes')
                    ->where('academic_session_id', $sessionId)
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'class_arm_id.required'   => 'Please select a class.',
            'class_arm_id.exists'     => 'The selected class does not exist.',
            'class_arm_id.unique'     => 'This class has already been added to the session.',
            'class_room_id.required'  => 'Please select a classroom.',
            'class_room_id.exists'    => 'The selected classroom does not exist.',
            'class_room_id.unique'    => 'This classroom is already assigned to another class in this session.',
        ];
    }
}
