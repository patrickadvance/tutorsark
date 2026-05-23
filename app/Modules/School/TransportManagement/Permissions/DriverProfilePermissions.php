<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum DriverProfilePermissions: string implements ModelPermission
{
    case VIEW_DRIVER_PROFILES = 'driver-profiles.view';
    case CREATE_DRIVER_PROFILES = 'driver-profiles.create';
    case EDIT_DRIVER_PROFILES = 'driver-profiles.edit';
    case DELETE_DRIVER_PROFILES = 'driver-profiles.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_DRIVER_PROFILES => 'View driver profiles',
            self::CREATE_DRIVER_PROFILES => 'Create new driver profiles',
            self::EDIT_DRIVER_PROFILES => 'Edit existing driver profiles',
            self::DELETE_DRIVER_PROFILES => 'Delete driver profiles',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_DRIVER_PROFILES,
            self::CREATE_DRIVER_PROFILES,
            self::EDIT_DRIVER_PROFILES,
            self::DELETE_DRIVER_PROFILES => ModuleEnum::TRANSPORT_MANAGEMENT,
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
