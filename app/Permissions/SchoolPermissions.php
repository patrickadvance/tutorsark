<?php

namespace App\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum SchoolPermissions: string implements ModulePermission
{
    case VIEW_SCHOOLS = 'schools.view';
    case CREATE_SCHOOLS = 'schools.create';
    case EDIT_SCHOOLS = 'schools.edit';
    case DELETE_SCHOOLS = 'schools.delete';
    case MANAGE_SCHOOL_SETTINGS = 'schools.settings';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SCHOOLS => 'View school information',
            self::CREATE_SCHOOLS => 'Create new schools',
            self::EDIT_SCHOOLS => 'Edit school information',
            self::DELETE_SCHOOLS => 'Delete schools',
            self::MANAGE_SCHOOL_SETTINGS => 'Manage school settings and configuration',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::SCHOOL_MANAGEMENT;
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
            default => true,
        };
    }
}
