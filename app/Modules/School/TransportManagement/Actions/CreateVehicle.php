<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\Vehicle;

class CreateVehicle
{
    public function handle(array $data): Vehicle
    {
        return Vehicle::create($data);
    }
}
