<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum VehicleMaintenancePermissions: string implements ModelPermission
{
    case VIEW_MAINTENANCE   = 'vehicle-maintenance.view';
    case CREATE_MAINTENANCE = 'vehicle-maintenance.create';
    case EDIT_MAINTENANCE   = 'vehicle-maintenance.edit';
    case DELETE_MAINTENANCE = 'vehicle-maintenance.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_MAINTENANCE   => 'View vehicle maintenance records',
            self::CREATE_MAINTENANCE => 'Create vehicle maintenance records',
            self::EDIT_MAINTENANCE   => 'Edit vehicle maintenance records',
            self::DELETE_MAINTENANCE => 'Delete vehicle maintenance records',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::TRANSPORT_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return false;
    }
}
