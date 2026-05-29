<?php

namespace App\Modules\School\FormManagement\Https\Requests;

use App\Modules\School\FormManagement\Enums\SubmissionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateFormSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'        => ['required', new Enum(SubmissionStatus::class)],
            'status_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
