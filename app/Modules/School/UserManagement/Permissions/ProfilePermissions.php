<?php

namespace App\Modules\School\UserManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum ProfilePermissions: string implements ModelPermission
{
    case VIEW_PROFILES   = 'profiles.view';
    case EDIT_PROFILES   = 'profiles.edit';
    case DELETE_PROFILES = 'profiles.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_PROFILES   => 'View any user profile',
            self::EDIT_PROFILES   => 'Edit any user profile',
            self::DELETE_PROFILES => 'Delete user profiles',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_PROFILES,
            self::EDIT_PROFILES,
            self::DELETE_PROFILES => ModuleEnum::USER_MANAGEMENT,
        };
    }

    public function isDefault(): bool
    {
        return $this === self::VIEW_PROFILES;
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
