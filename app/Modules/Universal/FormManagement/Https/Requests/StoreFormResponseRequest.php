<?php

namespace App\Modules\Universal\FormManagement\Https\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFormResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'form_submission_id' => ['required', 'integer', Rule::exists('form_submissions', 'id')],
            'form_field_id'      => ['required', 'integer', Rule::exists('form_fields', 'id')],
            'value'              => ['nullable', 'string', 'max:10000'],
        ];
    }
}
