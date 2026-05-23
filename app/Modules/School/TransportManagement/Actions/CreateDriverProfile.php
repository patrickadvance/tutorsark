<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\DriverProfile;

class CreateDriverProfile
{
    public function handle(array $data): DriverProfile
    {
        return DriverProfile::create($data);
    }
}
