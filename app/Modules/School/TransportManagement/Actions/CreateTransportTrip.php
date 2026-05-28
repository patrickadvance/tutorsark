<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Enums\TripStatus;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Models\TransportTrip;
use Illuminate\Support\Facades\Auth;

class CreateTransportTrip
{
    public function handle(TransportSchedule $schedule, array $data): TransportTrip
    {
        return TransportTrip::create([
            'school_id'             => $schedule->school_id,
            'transport_schedule_id' => $schedule->id,
            'date'                  => $data['date'],
            'schedule_type'         => $data['schedule_type'],
            'status'                => TripStatus::SCHEDULED->value,
            'relief_driver_id'      => $data['relief_driver_id'] ?? null,
            'relief_vehicle_id'     => $data['relief_vehicle_id'] ?? null,
            'estimated_departure_at' => $data['estimated_departure_at'] ?? null,
            'estimated_arrival_at'   => $data['estimated_arrival_at']   ?? null,
            'departed_at'           => $data['departed_at'] ?? null,
            'arrived_at'            => $data['arrived_at'] ?? null,
            'notes'                 => $data['notes'] ?? null,
            'created_by'            => Auth::id(),
        ]);
    }
}
