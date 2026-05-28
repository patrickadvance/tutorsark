<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum VehicleFuelLogPermissions: string implements ModelPermission
{
    case VIEW_FUEL_LOGS   = 'vehicle-fuel-logs.view';
    case CREATE_FUEL_LOGS = 'vehicle-fuel-logs.create';
    case EDIT_FUEL_LOGS   = 'vehicle-fuel-logs.edit';
    case DELETE_FUEL_LOGS = 'vehicle-fuel-logs.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FUEL_LOGS   => 'View vehicle fuel logs',
            self::CREATE_FUEL_LOGS => 'Log vehicle fuel fill-ups',
            self::EDIT_FUEL_LOGS   => 'Edit vehicle fuel log entries',
            self::DELETE_FUEL_LOGS => 'Delete vehicle fuel log entries',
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
