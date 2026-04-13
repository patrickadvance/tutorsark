<?php

namespace App\Http\Requests;

use App\Modules\School\SystemSettings\Enums\SchoolSettingsPermissions;
use Illuminate\Foundation\Http\FormRequest;

class ConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->request()->user()?->can(SchoolSettingsPermissions::MANAGE_SCHOOL_CONFIGURATION->value) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:255'],
            'value' => ['required'],
        ];
    }
}
