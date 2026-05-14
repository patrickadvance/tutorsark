<?php

namespace App\Modules\School\TimetableManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum PeriodPermissions: string implements ModelPermission
{
    case VIEW_PERIODS = 'periods.view';
    case CREATE_PERIODS = 'periods.create';
    case EDIT_PERIODS = 'periods.edit';
    case DELETE_PERIODS = 'periods.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_PERIODS => 'View class periods',
            self::CREATE_PERIODS => 'Create new class periods',
            self::EDIT_PERIODS => 'Edit existing class periods',
            self::DELETE_PERIODS => 'Delete class periods',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_PERIODS,
            self::CREATE_PERIODS,
            self::EDIT_PERIODS,
            self::DELETE_PERIODS => ModuleEnum::TIMETABLE_MANAGEMENT,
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
