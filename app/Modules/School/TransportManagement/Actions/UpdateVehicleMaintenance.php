<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\VehicleMaintenance;

class UpdateVehicleMaintenance
{
    public function handle(VehicleMaintenance $record, array $data): VehicleMaintenance
    {
        $record->update($data);

        return $record;
    }
}
