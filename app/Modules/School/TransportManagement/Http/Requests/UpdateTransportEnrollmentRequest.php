<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransportEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'address_id'             => ['nullable', 'integer', 'exists:addresses,id'],
            'pickup_address'         => ['nullable', 'array'],
            'pickup_address.address' => ['required_with:pickup_address', 'string', 'max:500'],
            'pickup_address.city'    => ['nullable', 'string', 'max:100'],
            'pickup_address.state'   => ['nullable', 'string', 'max:100'],
            'pickup_address.country' => ['nullable', 'string', 'max:100'],
            'pickup_address.postal_code' => ['nullable', 'string', 'max:20'],
            'pickup_address.latitude'     => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_address.longitude'    => ['nullable', 'numeric', 'between:-180,180'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
        ];
    }
}
