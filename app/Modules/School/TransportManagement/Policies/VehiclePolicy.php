<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Modules\School\TransportManagement\Permissions\VehiclePermissions;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(VehiclePermissions::VIEW_VEHICLES->value);
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return $user->hasPermissionTo(VehiclePermissions::VIEW_VEHICLES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(VehiclePermissions::CREATE_VEHICLES->value);
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->hasPermissionTo(VehiclePermissions::EDIT_VEHICLES->value);
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return false;
    }

    public function restore(User $user, Vehicle $vehicle): bool
    {
        return $user->hasPermissionTo(VehiclePermissions::EDIT_VEHICLES->value);
    }

    public function forceDelete(User $user, Vehicle $vehicle): bool
    {
        return false;
    }
}
