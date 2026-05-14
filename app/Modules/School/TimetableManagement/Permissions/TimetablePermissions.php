<?php

namespace App\Modules\School\TimetableManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TimetablePermissions: string implements ModelPermission
{
    case VIEW_TIMETABLES = 'timetables.view';
    case CREATE_TIMETABLES = 'timetables.create';
    case EDIT_TIMETABLES = 'timetables.edit';
    case DELETE_TIMETABLES = 'timetables.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TIMETABLES => 'View class timetables',
            self::CREATE_TIMETABLES => 'Create new timetables',
            self::EDIT_TIMETABLES => 'Edit existing timetables',
            self::DELETE_TIMETABLES => 'Delete timetables',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_TIMETABLES,
            self::CREATE_TIMETABLES,
            self::EDIT_TIMETABLES,
            self::DELETE_TIMETABLES => ModuleEnum::TIMETABLE_MANAGEMENT,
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
