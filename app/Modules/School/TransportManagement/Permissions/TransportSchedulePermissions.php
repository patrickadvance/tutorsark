<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TransportSchedulePermissions: string implements ModelPermission
{
    case VIEW_TRANSPORT_SCHEDULES   = 'transport-schedules.view';
    case CREATE_TRANSPORT_SCHEDULES = 'transport-schedules.create';
    case EDIT_TRANSPORT_SCHEDULES   = 'transport-schedules.edit';
    case DELETE_TRANSPORT_SCHEDULES = 'transport-schedules.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TRANSPORT_SCHEDULES   => 'View transport schedules',
            self::CREATE_TRANSPORT_SCHEDULES => 'Create new transport schedules',
            self::EDIT_TRANSPORT_SCHEDULES   => 'Edit existing transport schedules',
            self::DELETE_TRANSPORT_SCHEDULES => 'Delete transport schedules',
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
