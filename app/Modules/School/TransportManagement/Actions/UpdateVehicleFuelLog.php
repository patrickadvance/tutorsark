<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\VehicleFuelLog;

class UpdateVehicleFuelLog
{
    public function handle(VehicleFuelLog $log, array $data): VehicleFuelLog
    {
        if (
            isset($data['liters_filled'], $data['cost_per_liter'])
            && $data['liters_filled'] > 0
            && $data['cost_per_liter'] > 0
            && empty($data['total_cost'])
        ) {
            $data['total_cost'] = round((float) $data['liters_filled'] * (float) $data['cost_per_liter'], 2);
        }

        $log->update($data);

        return $log;
    }
}
