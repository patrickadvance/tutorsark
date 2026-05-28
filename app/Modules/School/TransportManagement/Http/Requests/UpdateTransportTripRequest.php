<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransportTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'relief_driver_id'  => ['nullable', 'integer', 'exists:users,id'],
            'relief_vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.unique' => 'A trip already exists for this schedule on this date with the same type.',
        ];
    }
}
