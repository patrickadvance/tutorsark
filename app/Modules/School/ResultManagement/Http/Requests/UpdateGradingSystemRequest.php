<?php

namespace App\Modules\School\ResultManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradingSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $gradingSystemId = $this->route('grading_system')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('grading_systems', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($gradingSystemId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['boolean'],
        ];
    }
}
