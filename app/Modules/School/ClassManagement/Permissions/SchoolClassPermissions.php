<?php

namespace App\Modules\School\ClassManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum SchoolClassPermissions: string implements ModelPermission
{
    case VIEW_CLASSES = 'classes.view';
    case CREATE_CLASSES = 'classes.create';
    case EDIT_CLASSES = 'classes.edit';
    case DELETE_CLASSES = 'classes.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_CLASSES => 'View school classes',
            self::CREATE_CLASSES => 'Create new school classes',
            self::EDIT_CLASSES => 'Edit existing school classes',
            self::DELETE_CLASSES => 'Delete school classes',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_CLASSES,
            self::CREATE_CLASSES,
            self::EDIT_CLASSES,
            self::DELETE_CLASSES => ModuleEnum::CLASS_MANAGEMENT,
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
