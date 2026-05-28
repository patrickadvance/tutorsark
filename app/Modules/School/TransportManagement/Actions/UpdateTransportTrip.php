<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\TransportTrip;

class UpdateTransportTrip
{
    public function handle(TransportTrip $trip, array $data): TransportTrip
    {
        // Only update keys explicitly sent — allows nullable fields to be cleared
        $fields  = ['date', 'schedule_type', 'status', 'relief_driver_id', 'relief_vehicle_id', 'estimated_departure_at', 'estimated_arrival_at', 'departed_at', 'arrived_at', 'notes'];
        $payload = array_intersect_key($data, array_flip($fields));

        $trip->update($payload);

        return $trip->fresh();
    }
}
