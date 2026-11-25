<?php

namespace App\Modules\School\SystemSettings\Enums;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum SchoolSettingsPermissions: string implements ModelPermission
{
    case VIEW_SCHOOL_CONFIGURATION = 'school-configuration.view';
    case MANAGE_SCHOOL_CONFIGURATION = 'school-configuration.manage';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SCHOOL_CONFIGURATION => 'View school configuration settings',
            self::MANAGE_SCHOOL_CONFIGURATION => 'Update school configuration settings',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_SCHOOL_CONFIGURATION,
            self::MANAGE_SCHOOL_CONFIGURATION => ModuleEnum::SCHOOL_SYSTEM_SETTINGS,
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
