<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\TransportManagement\Enums\MaintenanceStatus;
use App\Modules\School\TransportManagement\Enums\MaintenanceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'maintenance_type'      => ['required', 'string', Rule::in(MaintenanceType::values())],
            'title'                 => ['required', 'string', 'max:255'],
            'status'                => ['required', 'string', Rule::in(MaintenanceStatus::values())],
            'service_provider'      => ['nullable', 'string', 'max:255'],
            'cost'                  => ['nullable', 'numeric', 'min:0'],
            'odometer_reading'      => ['nullable', 'integer', 'min:0'],
            'scheduled_date'        => ['nullable', 'date'],
            'maintenance_date'      => ['required', 'date'],
            'completed_date'        => ['nullable', 'date', 'after_or_equal:maintenance_date'],
            'next_maintenance_date' => ['nullable', 'date'],
            'next_service_odometer' => ['nullable', 'integer', 'min:0'],
            'notes'                 => ['nullable', 'string', 'max:2000'],
        ];
    }
}
