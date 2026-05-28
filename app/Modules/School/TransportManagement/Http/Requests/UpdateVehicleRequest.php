<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\TransportManagement\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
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
        /** @var Vehicle|null $vehicle */
        $vehicle = $this->route('vehicle');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('vehicles', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($vehicle?->id),
            ],
            'plate_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('vehicles', 'plate_number')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($vehicle?->id),
            ],
            'brand'        => ['required', 'string', 'max:100'],
            'model'        => ['required', 'string', 'max:100'],
            'fuel_type'    => ['required', 'string', 'max:50'],
            'tracker_device_id'   => ['nullable', 'string', 'max:100'],
            'current_latitude'    => ['nullable', 'numeric', 'between:-90,90'],
            'current_longitude'   => ['nullable', 'numeric', 'between:-180,180'],
            'year'                => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'seat_capacity'       => ['required', 'integer', 'min:0'],
            'fuel_capacity'       => ['nullable', 'numeric', 'min:0'],
            'notes'               => ['nullable', 'string', 'max:1000'],
            'is_active'           => ['sometimes', 'boolean'],
        ];
    }
}
