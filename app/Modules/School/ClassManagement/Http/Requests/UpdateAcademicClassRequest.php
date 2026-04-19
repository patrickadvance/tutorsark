<?php

namespace App\Modules\School\ClassManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $academicClass   = $this->route('academic_class');
        $sessionId       = $academicClass->academic_session_id;
        $academicClassId = $academicClass->id;

        return [
            'class_arm_id' => [
                'required',
                'integer',
                'exists:class_arms,id',
                Rule::unique('academic_classes')
                    ->where('academic_session_id', $sessionId)
                    ->whereNull('deleted_at')
                    ->ignore($academicClassId),
            ],
            'class_room_id' => [
                'required',
                'integer',
                Rule::exists('class_rooms', 'id')->where('is_active', true),
                Rule::unique('academic_classes')
                    ->where('academic_session_id', $sessionId)
                    ->whereNull('deleted_at')
                    ->ignore($academicClassId),
            ],
            'grading_system_uuid' => ['nullable', 'string', 'exists:grading_systems,uuid'],
            'teacher_id'           => ['required', 'integer', 'exists:users,id'],
            'assistant_teacher_id' => ['nullable', 'integer', 'exists:users,id', 'different:teacher_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_arm_id.required'          => 'Please select a class.',
            'class_arm_id.exists'            => 'The selected class does not exist.',
            'class_arm_id.unique'            => 'This class has already been added to the session.',
            'class_room_id.required'         => 'Please select a classroom.',
            'class_room_id.exists'           => 'The selected classroom does not exist.',
            'class_room_id.unique'           => 'This classroom is already assigned to another class in this session.',
            'grading_system_uuid.exists'     => 'The selected grading system does not exist.',
            'teacher_id.required'            => 'Please select a class teacher.',
            'teacher_id.exists'              => 'The selected teacher does not exist.',
            'assistant_teacher_id.exists'    => 'The selected assistant teacher does not exist.',
            'assistant_teacher_id.different' => 'The assistant teacher must be different from the class teacher.',
        ];
    }
}
