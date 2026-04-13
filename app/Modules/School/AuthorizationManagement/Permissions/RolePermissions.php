<?php

namespace App\Modules\School\AuthorizationManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum RolePermissions: string implements ModulePermission
{
    case VIEW_ROLES   = 'roles.view';
    case CREATE_ROLES = 'roles.create';
    case EDIT_ROLES   = 'roles.edit';
    case DELETE_ROLES = 'roles.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ROLES   => 'View roles and their permissions',
            self::CREATE_ROLES => 'Create new roles',
            self::EDIT_ROLES   => 'Edit existing roles',
            self::DELETE_ROLES => 'Delete roles',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::AUTHORIZATION_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return $this === self::VIEW_ROLES;
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
