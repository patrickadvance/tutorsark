<?php

namespace App\Modules\School\SubjectManagement\Http\Requests;

use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Subject|null $existing */
        $existing  = $this->route('subject');
        $subjectId = $existing?->id;

        // Only enforce system-catalog clash if the value is actually changing
        $nameChanging = ! $existing || $existing->name !== $this->input('name');
        $codeChanging = ! $existing || $existing->code !== $this->input('code');

        $nameRules = [
            'required',
            'string',
            'max:255',
            Rule::unique('subjects', 'name')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
                ->ignore($subjectId),
        ];

        if ($nameChanging) {
            $nameRules[] = Rule::unique('subjects', 'name')
                ->where('is_system', true)
                ->whereNull('deleted_at');
        }

        $codeRules = [
            'required',
            'string',
            'max:10',
            Rule::unique('subjects', 'code')
                ->where('school_id', tenant('id'))
                ->whereNull('deleted_at')
                ->ignore($subjectId),
        ];

        if ($codeChanging) {
            $codeRules[] = Rule::unique('subjects', 'code')
                ->where('is_system', true)
                ->whereNull('deleted_at');
        }

        return [
            'name'        => $nameRules,
            'code'        => $codeRules,
            'description' => ['nullable', 'string', 'max:1000'],
            'type'        => ['required', 'string', Rule::in(Subject::types())],
            'is_active'   => ['boolean'],
        ];
    }
}
