<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVehicleFuelLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var \App\Modules\School\TransportManagement\Models\Vehicle $vehicle */
        $vehicle  = $this->route('vehicle');
        $maxQty   = $vehicle?->fuel_capacity ? "max:{$vehicle->fuel_capacity}" : null;

        return [
            'fueled_at'        => ['required', 'date'],
            'fuel_type'        => ['required', 'string', 'max:50'],
            'quantity'         => array_filter(['required', 'numeric', 'min:0.01', $maxQty]),
            'unit_price'       => ['required', 'numeric', 'min:0'],
            'total_cost'       => ['required', 'numeric', 'min:0'],
            'odometer_reading' => ['required', 'integer', 'min:0'],
            'fuel_station'     => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }
}
