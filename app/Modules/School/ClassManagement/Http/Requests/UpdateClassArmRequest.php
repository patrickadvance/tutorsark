<?php

namespace App\Modules\School\ClassManagement\Http\Requests;

use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassArmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $schoolClassId = $this->input('school_class_id');
        $name          = trim($this->input('name', ''));

        if ($schoolClassId && $name) {
            $schoolClass = SchoolClass::find($schoolClassId);
            if ($schoolClass?->code) {
                $this->merge(['code' => ClassArm::generateCode($schoolClass, $name)]);
            }
        }
    }

    public function rules(): array
    {
        $armId = $this->route('class_arm')?->id;

        return [
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', tenant('id'))],
            'class_room_id'   => [
                'nullable',
                'integer',
                Rule::exists('class_rooms', 'id')->where('school_id', tenant('id')),
                Rule::unique('class_arms', 'class_room_id')
                    ->where('school_id', tenant('id'))
                    ->whereNotNull('class_room_id')
                    ->whereNull('deleted_at')
                    ->ignore($armId),
            ],
            'name'            => ['required', 'string', 'max:100'],
            'code'            => [
                'required',
                'string',
                'max:20',
                Rule::unique('class_arms', 'code')
                    ->where('school_id', tenant('id'))
                    ->where('school_class_id', $this->input('school_class_id'))
                    ->whereNull('deleted_at')
                    ->ignore($armId),
            ],
            'description'     => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'school_class_id.required' => 'Please select a class.',
            'school_class_id.exists'   => 'The selected class is invalid.',
            'class_room_id.exists'     => 'The selected classroom is invalid.',
            'class_room_id.unique'     => 'This classroom is already assigned to another arm.',
            'name.required'            => 'The arm name is required.',
            'code.unique'              => 'An arm starting with this letter already exists in this class.',
        ];
    }
}
