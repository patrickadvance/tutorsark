<?php

namespace App\Modules\School\HostelManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum HostelRoomPermissions: string implements ModelPermission
{
    case VIEW_HOSTEL_ROOMS = 'hostel-rooms.view';
    case CREATE_HOSTEL_ROOMS = 'hostel-rooms.create';
    case EDIT_HOSTEL_ROOMS = 'hostel-rooms.edit';
    case DELETE_HOSTEL_ROOMS = 'hostel-rooms.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_HOSTEL_ROOMS => 'View hostel rooms',
            self::CREATE_HOSTEL_ROOMS => 'Create new hostel rooms',
            self::EDIT_HOSTEL_ROOMS => 'Edit existing hostel rooms',
            self::DELETE_HOSTEL_ROOMS => 'Delete hostel rooms',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::HOSTEL_MANAGEMENT;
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
