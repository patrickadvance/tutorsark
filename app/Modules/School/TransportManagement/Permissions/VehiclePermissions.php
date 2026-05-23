<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum VehiclePermissions: string implements ModelPermission
{
    case VIEW_VEHICLES = 'vehicles.view';
    case CREATE_VEHICLES = 'vehicles.create';
    case EDIT_VEHICLES = 'vehicles.edit';
    case DELETE_VEHICLES = 'vehicles.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_VEHICLES => 'View vehicles',
            self::CREATE_VEHICLES => 'Create new vehicles',
            self::EDIT_VEHICLES => 'Edit existing vehicles',
            self::DELETE_VEHICLES => 'Delete vehicles',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_VEHICLES,
            self::CREATE_VEHICLES,
            self::EDIT_VEHICLES,
            self::DELETE_VEHICLES => ModuleEnum::TRANSPORT_MANAGEMENT,
        };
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
