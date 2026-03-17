<?php

namespace App\Modules\DeveloperAccess\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'redirect_uris' => 'required|array',
            'redirect_uris.*' => 'url',
            'confidential' => 'boolean',
            'enable_device_flow' => 'boolean',
        ];
    }
}
