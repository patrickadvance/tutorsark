<?php

namespace App\Modules\School\UserManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum UserPermissions: string implements ModelPermission
{
    case VIEW_USERS = 'users.view';
    case CREATE_USERS = 'users.create';
    case EDIT_USERS = 'users.edit';
    case DELETE_USERS = 'users.delete';
    case IMPERSONATE_USERS = 'users.impersonate';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_USERS => 'View user profiles and information',
            self::CREATE_USERS => 'Create new user accounts',
            self::EDIT_USERS => 'Edit user profiles and information',
            self::DELETE_USERS => 'Delete user accounts',
            self::IMPERSONATE_USERS => 'Login as another user',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_USERS,
            self::CREATE_USERS,
            self::EDIT_USERS,
            self::DELETE_USERS => ModuleEnum::USER_MANAGEMENT,
            self::IMPERSONATE_USERS => null,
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
            self::IMPERSONATE_USERS => true,
            default => false,
        };
    }
}
