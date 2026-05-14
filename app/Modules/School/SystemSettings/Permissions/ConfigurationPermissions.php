<?php

namespace App\Modules\School\SystemSettings\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum ConfigurationPermissions: string implements ModelPermission
{
    case VIEW_CONFIGURATIONS   = 'configurations.view';
    case CREATE_CONFIGURATIONS = 'configurations.create';
    case EDIT_CONFIGURATIONS   = 'configurations.edit';
    case DELETE_CONFIGURATIONS = 'configurations.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_CONFIGURATIONS   => 'View system configurations',
            self::CREATE_CONFIGURATIONS => 'Create system configurations',
            self::EDIT_CONFIGURATIONS   => 'Edit system configurations',
            self::DELETE_CONFIGURATIONS => 'Delete system configurations',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_CONFIGURATIONS,
            self::CREATE_CONFIGURATIONS,
            self::EDIT_CONFIGURATIONS,
            self::DELETE_CONFIGURATIONS => null,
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
            default => true,
        };
    }
}
