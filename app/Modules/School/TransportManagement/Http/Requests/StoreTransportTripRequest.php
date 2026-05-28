<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\TransportManagement\Enums\ScheduleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransportTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schedule = $this->route('transport_schedule');

        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('transport_trips', 'date')
                    ->where('transport_schedule_id', $schedule?->id)
                    ->where('schedule_type', $this->input('schedule_type'))
                    ->whereNull('deleted_at'),
            ],
            'schedule_type'     => ['required', Rule::in(ScheduleType::tripValues())],
            'relief_driver_id'  => ['nullable', 'integer', 'exists:users,id'],
            'relief_vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'departed_at'         => ['nullable', 'date'],
            'arrived_at'          => ['nullable', 'date', 'after_or_equal:departed_at'],
            'estimated_departure_at' => ['required', 'date_format:H:i'],
            'estimated_arrival_at'   => ['required', 'date_format:H:i', 'after:estimated_departure_at'],
            'notes'               => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.unique' => 'A trip already exists for this schedule on this date with the same type.',
        ];
    }
}
