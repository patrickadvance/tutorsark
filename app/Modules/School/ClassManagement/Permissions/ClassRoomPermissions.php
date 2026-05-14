<?php

namespace App\Modules\School\ClassManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum ClassRoomPermissions: string implements ModelPermission
{
    case VIEW_CLASS_ROOMS = 'class-rooms.view';
    case CREATE_CLASS_ROOMS = 'class-rooms.create';
    case EDIT_CLASS_ROOMS = 'class-rooms.edit';
    case DELETE_CLASS_ROOMS = 'class-rooms.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_CLASS_ROOMS => 'View classrooms',
            self::CREATE_CLASS_ROOMS => 'Create new classrooms',
            self::EDIT_CLASS_ROOMS => 'Edit existing classrooms',
            self::DELETE_CLASS_ROOMS => 'Delete classrooms',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_CLASS_ROOMS,
            self::CREATE_CLASS_ROOMS,
            self::EDIT_CLASS_ROOMS,
            self::DELETE_CLASS_ROOMS => ModuleEnum::CLASS_MANAGEMENT,
        };
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
