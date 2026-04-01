<?php

namespace App\Modules\School\IdCardManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIdCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $idCard = $this->route('idCard');

        return [
            'rfid_uid' => ['nullable', 'string', 'max:100', Rule::unique('id_cards', 'rfid_uid')->whereNull('deleted_at')->ignore($idCard->id)],
        ];
    }
}
