<?php

namespace App\Modules\School\ClassManagement\Http\Requests;

use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $divisionId = $this->input('division_id');
        $level      = (int) $this->input('level', 0);

        if ($divisionId) {
            $division = Division::find($divisionId);
            if ($division?->code) {
                $this->merge(['code' => SchoolClass::generateCode($division, $level)]);
            }
        }
    }

    public function rules(): array
    {
        $classId = $this->route('school_class')?->id;

        return [
            'division_id'  => ['required', 'integer', Rule::exists('divisions', 'id')->where('school_id', tenant('id'))],
            'name'         => [
                'required',
                'string',
                'max:255',
                Rule::unique('school_classes', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($classId),
            ],
            'code'         => [
                'required',
                'string',
                'max:50',
                Rule::unique('school_classes', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($classId),
            ],
            'description'  => ['nullable', 'string', 'max:1000'],
            'level'        => [
                'required',
                'integer',
                'min:1',
                Rule::unique('school_classes', 'level')
                    ->where('school_id', tenant('id'))
                    ->where('division_id', $this->input('division_id'))
                    ->whereNull('deleted_at')
                    ->ignore($classId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'division_id.required' => 'Please select a division.',
            'division_id.exists'   => 'The selected division is invalid.',
            'name.required'        => 'The class name is required.',
            'name.unique'          => 'A class with this name already exists.',
            'code.unique'          => 'A class with this code already exists. Choose a different level or division.',
            'level.required'       => 'The class level is required.',
            'level.min'            => 'The level must be at least 1.',
            'level.unique'         => 'A class at this level already exists in the selected division.',
        ];
    }
}
