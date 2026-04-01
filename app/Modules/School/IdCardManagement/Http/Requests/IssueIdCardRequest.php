<?php

namespace App\Modules\School\IdCardManagement\Http\Requests;

use App\Modules\School\IdCardManagement\Enums\IdCardStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueIdCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rfid_uid'            => ['nullable', 'string', 'max:100', Rule::unique('id_cards', 'rfid_uid')->whereNull('deleted_at')],
            'issued_at'           => ['nullable', 'date'],
            'academic_session_id' => ['nullable', 'exists:academic_sessions,id'],
        ];
    }
}
