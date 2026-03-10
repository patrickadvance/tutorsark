<?php

namespace App\Modules\Universal\FormManagement\Https\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFormResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'value' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
