<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\DriverProfile;

class UpdateDriverProfile
{
    public function handle(DriverProfile $driverProfile, array $data): DriverProfile
    {
        $driverProfile->update($data);

        return $driverProfile;
    }
}
