<?php

namespace App\Modules\School\IdCardManagement\Http\Requests;

use App\Modules\School\IdCardManagement\Enums\IdCardStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeIdCardStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(IdCardStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
