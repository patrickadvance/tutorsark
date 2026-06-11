<?php

namespace App\Modules\School\TransportManagement\Observers;

use App\Modules\School\TransportManagement\Models\DriverProfile;

class DriverProfileObserver
{
    /**
     * Handle the DriverProfile "created" event.
     *
     * Automatically assign the driver role to the user when a driver profile is created.
     */
    public function created(DriverProfile $driverProfile): void
    {
        $driverProfile->user->assignContextRole('driver', tenant());
    }
}
