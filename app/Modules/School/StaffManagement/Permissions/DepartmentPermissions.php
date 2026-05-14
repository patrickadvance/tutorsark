<?php

namespace App\Modules\School\StaffManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum DepartmentPermissions: string implements ModelPermission
{
    case VIEW_DEPARTMENTS = 'departments.view';
    case CREATE_DEPARTMENTS = 'departments.create';
    case EDIT_DEPARTMENTS = 'departments.edit';
    case DELETE_DEPARTMENTS = 'departments.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_DEPARTMENTS => 'View departments',
            self::CREATE_DEPARTMENTS => 'Create new departments',
            self::EDIT_DEPARTMENTS => 'Edit existing departments',
            self::DELETE_DEPARTMENTS => 'Delete departments',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_DEPARTMENTS,
            self::CREATE_DEPARTMENTS,
            self::EDIT_DEPARTMENTS,
            self::DELETE_DEPARTMENTS => ModuleEnum::STAFF_MANAGEMENT,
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
