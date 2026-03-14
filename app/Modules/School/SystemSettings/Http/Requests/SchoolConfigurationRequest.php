<?php

namespace App\Modules\School\SystemSettings\Http\Requests;

use App\Modules\School\SystemSettings\Support\SchoolConfigurationSchema;
use Illuminate\Foundation\Http\FormRequest;

class SchoolConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('school-configuration.manage') ?? false;
    }

    public function rules(): array
    {
        return SchoolConfigurationSchema::validationRules();
    }
}
