<?php

namespace App\Modules\School\TimetableManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum TimetablePermissions: string implements ModulePermission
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

    public function module(): ModuleEnum
    {
        return ModuleEnum::TIMETABLE_MANAGEMENT;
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
