<?php

namespace App\Modules\School\StaffManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum StaffProfilePermissions: string implements ModelPermission
{
    case VIEW_STAFF_PROFILES = 'staff-profiles.view';
    case CREATE_STAFF_PROFILES = 'staff-profiles.create';
    case EDIT_STAFF_PROFILES = 'staff-profiles.edit';
    case DELETE_STAFF_PROFILES = 'staff-profiles.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_STAFF_PROFILES => 'View staff profiles',
            self::CREATE_STAFF_PROFILES => 'Create new staff profiles',
            self::EDIT_STAFF_PROFILES => 'Edit existing staff profiles',
            self::DELETE_STAFF_PROFILES => 'Delete staff profiles',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_STAFF_PROFILES,
            self::CREATE_STAFF_PROFILES,
            self::EDIT_STAFF_PROFILES,
            self::DELETE_STAFF_PROFILES => ModuleEnum::STAFF_MANAGEMENT,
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
