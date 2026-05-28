<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\VehicleFuelLog;
use App\Modules\School\TransportManagement\Permissions\VehicleFuelLogPermissions;

class VehicleFuelLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(VehicleFuelLogPermissions::VIEW_FUEL_LOGS->value);
    }

    public function view(User $user, VehicleFuelLog $log): bool
    {
        return $user->can(VehicleFuelLogPermissions::VIEW_FUEL_LOGS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(VehicleFuelLogPermissions::CREATE_FUEL_LOGS->value);
    }

    public function update(User $user, VehicleFuelLog $log): bool
    {
        return $user->can(VehicleFuelLogPermissions::EDIT_FUEL_LOGS->value);
    }

    public function delete(User $user, VehicleFuelLog $log): bool
    {
        return $user->can(VehicleFuelLogPermissions::DELETE_FUEL_LOGS->value);
    }

    public function restore(User $user, VehicleFuelLog $log): bool
    {
        return $user->can(VehicleFuelLogPermissions::EDIT_FUEL_LOGS->value);
    }

    public function forceDelete(User $user, VehicleFuelLog $log): bool
    {
        return false;
    }
}
