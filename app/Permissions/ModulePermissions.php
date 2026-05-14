<?php

namespace App\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum ModulePermissions: string implements ModelPermission
{
    case VIEW_MODULES   = 'modules.view';
    case CREATE_MODULES = 'modules.create';
    case EDIT_MODULES   = 'modules.edit';
    case DELETE_MODULES = 'modules.delete';
    case TOGGLE_MODULES = 'modules.toggle';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_MODULES   => 'View system modules',
            self::CREATE_MODULES => 'Create system modules',
            self::EDIT_MODULES   => 'Edit system modules',
            self::DELETE_MODULES => 'Delete system modules',
            self::TOGGLE_MODULES => 'Enable or disable system modules',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_MODULES,
            self::CREATE_MODULES,
            self::EDIT_MODULES,
            self::DELETE_MODULES,
            self::TOGGLE_MODULES => null,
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
