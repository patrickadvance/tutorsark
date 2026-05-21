<?php

namespace App\Modules\School\AdmissionManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum AdmissionSchedulePermissions: string implements ModelPermission
{
    case VIEW_ADMISSION_SCHEDULES   = 'admission-schedules.view';
    case CREATE_ADMISSION_SCHEDULES = 'admission-schedules.create';
    case EDIT_ADMISSION_SCHEDULES   = 'admission-schedules.edit';
    case DELETE_ADMISSION_SCHEDULES = 'admission-schedules.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ADMISSION_SCHEDULES   => 'View admission schedules',
            self::CREATE_ADMISSION_SCHEDULES => 'Create new admission schedules',
            self::EDIT_ADMISSION_SCHEDULES   => 'Edit and manage admission schedules',
            self::DELETE_ADMISSION_SCHEDULES => 'Delete admission schedules',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_ADMISSION_SCHEDULES,
            self::CREATE_ADMISSION_SCHEDULES,
            self::EDIT_ADMISSION_SCHEDULES,
            self::DELETE_ADMISSION_SCHEDULES => ModuleEnum::ADMISSION_MANAGEMENT,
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
