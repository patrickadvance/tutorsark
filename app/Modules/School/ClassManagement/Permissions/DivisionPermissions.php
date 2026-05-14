<?php

namespace App\Modules\School\ClassManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum DivisionPermissions: string implements ModelPermission
{
    case VIEW_DIVISIONS = 'divisions.view';
    case CREATE_DIVISIONS = 'divisions.create';
    case EDIT_DIVISIONS = 'divisions.edit';
    case DELETE_DIVISIONS = 'divisions.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_DIVISIONS => 'View school divisions',
            self::CREATE_DIVISIONS => 'Create new divisions',
            self::EDIT_DIVISIONS => 'Edit existing divisions',
            self::DELETE_DIVISIONS => 'Delete divisions',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_DIVISIONS,
            self::CREATE_DIVISIONS,
            self::EDIT_DIVISIONS,
            self::DELETE_DIVISIONS => ModuleEnum::CLASS_MANAGEMENT,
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
