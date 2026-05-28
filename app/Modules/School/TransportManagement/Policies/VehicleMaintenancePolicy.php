<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\VehicleMaintenance;
use App\Modules\School\TransportManagement\Permissions\VehicleMaintenancePermissions;

class VehicleMaintenancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(VehicleMaintenancePermissions::VIEW_MAINTENANCE->value);
    }

    public function view(User $user, VehicleMaintenance $record): bool
    {
        return $user->can(VehicleMaintenancePermissions::VIEW_MAINTENANCE->value);
    }

    public function create(User $user): bool
    {
        return $user->can(VehicleMaintenancePermissions::CREATE_MAINTENANCE->value);
    }

    public function update(User $user, VehicleMaintenance $record): bool
    {
        return $user->can(VehicleMaintenancePermissions::EDIT_MAINTENANCE->value);
    }

    public function delete(User $user, VehicleMaintenance $record): bool
    {
        return $user->can(VehicleMaintenancePermissions::DELETE_MAINTENANCE->value);
    }

    public function restore(User $user, VehicleMaintenance $record): bool
    {
        return $user->can(VehicleMaintenancePermissions::EDIT_MAINTENANCE->value);
    }

    public function forceDelete(User $user, VehicleMaintenance $record): bool
    {
        return false;
    }
}
