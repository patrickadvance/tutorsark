<?php

namespace App\Modules\School\ClassManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum ClassArmPermissions: string implements ModelPermission
{
    case VIEW_CLASS_ARMS = 'class-arms.view';
    case CREATE_CLASS_ARMS = 'class-arms.create';
    case EDIT_CLASS_ARMS = 'class-arms.edit';
    case DELETE_CLASS_ARMS = 'class-arms.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_CLASS_ARMS => 'View class arms/sections',
            self::CREATE_CLASS_ARMS => 'Create new class arms/sections',
            self::EDIT_CLASS_ARMS => 'Edit existing class arms/sections',
            self::DELETE_CLASS_ARMS => 'Delete class arms/sections',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_CLASS_ARMS,
            self::CREATE_CLASS_ARMS,
            self::EDIT_CLASS_ARMS,
            self::DELETE_CLASS_ARMS => ModuleEnum::CLASS_MANAGEMENT,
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
