<?php

namespace App\Modules\School\AuthorizationManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum PermissionPermissions: string implements ModelPermission
{
    case VIEW_PERMISSIONS   = 'permissions.view';
    case CREATE_PERMISSIONS = 'permissions.create';
    case EDIT_PERMISSIONS   = 'permissions.edit';
    case DELETE_PERMISSIONS = 'permissions.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_PERMISSIONS   => 'View permissions list',
            self::CREATE_PERMISSIONS => 'Create new permissions',
            self::EDIT_PERMISSIONS   => 'Edit existing permissions',
            self::DELETE_PERMISSIONS => 'Delete permissions',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_PERMISSIONS => ModuleEnum::AUTHORIZATION_MANAGEMENT,
            self::CREATE_PERMISSIONS,
            self::EDIT_PERMISSIONS,
            self::DELETE_PERMISSIONS => null,
        };
    }

    public function isDefault(): bool
    {
        return $this === self::VIEW_PERMISSIONS;
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            self::CREATE_PERMISSIONS,
            self::EDIT_PERMISSIONS,
            self::DELETE_PERMISSIONS => true,
            default => false,
        };
    }
}
