<?php

namespace App\Modules\Universal\FormManagement\Https\Requests;

use App\Modules\Universal\FormManagement\Enums\FormStatus;
use App\Modules\Universal\FormManagement\Models\Form;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge([
            'title'                      => ['required', 'string', 'max:255'],
            'description'                => ['nullable', 'string', 'max:2000'],
            'status'                     => ['sometimes', new Enum(FormStatus::class)],
            'requires_authentication'    => ['boolean'],
            'allow_multiple_submissions' => ['boolean'],
            'send_email_notification'    => ['boolean'],
            'required'                   => ['boolean'],
            'opens_at'                   => ['nullable', 'date'],
            'closes_at'                  => ['nullable', 'date', 'after_or_equal:opens_at'],
            'max_submissions'            => ['nullable', 'integer', 'min:1'],
            'settings'                   => ['nullable', 'array'],
        ], Form::getSettingsValidationRules());
    }
}
