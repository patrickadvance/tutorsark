<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\Vehicle;

class UpdateVehicle
{
    public function handle(Vehicle $vehicle, array $data): Vehicle
    {
        $vehicle->update($data);

        return $vehicle;
    }
}
