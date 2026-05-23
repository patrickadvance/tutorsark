<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\DriverProfile;
use App\Modules\School\TransportManagement\Permissions\DriverProfilePermissions;

class DriverProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(DriverProfilePermissions::VIEW_DRIVER_PROFILES->value);
    }

    public function view(User $user, DriverProfile $driverProfile): bool
    {
        return $user->hasPermissionTo(DriverProfilePermissions::VIEW_DRIVER_PROFILES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(DriverProfilePermissions::CREATE_DRIVER_PROFILES->value);
    }

    public function update(User $user, DriverProfile $driverProfile): bool
    {
        return $user->hasPermissionTo(DriverProfilePermissions::EDIT_DRIVER_PROFILES->value);
    }

    public function delete(User $user, DriverProfile $driverProfile): bool
    {
        return false;
    }

    public function restore(User $user, DriverProfile $driverProfile): bool
    {
        return $user->hasPermissionTo(DriverProfilePermissions::EDIT_DRIVER_PROFILES->value);
    }

    public function forceDelete(User $user, DriverProfile $driverProfile): bool
    {
        return $user->hasPermissionTo(DriverProfilePermissions::DELETE_DRIVER_PROFILES->value);
    }
}
