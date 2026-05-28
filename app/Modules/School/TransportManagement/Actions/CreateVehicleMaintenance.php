<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Modules\School\TransportManagement\Models\VehicleMaintenance;

class CreateVehicleMaintenance
{
    public function handle(Vehicle $vehicle, array $data): VehicleMaintenance
    {
        return $vehicle->maintenances()->create($data);
    }
}
