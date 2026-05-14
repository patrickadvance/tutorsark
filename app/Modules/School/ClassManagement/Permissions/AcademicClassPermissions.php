<?php

namespace App\Modules\School\ClassManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum AcademicClassPermissions: string implements ModelPermission
{
    case VIEW_ACADEMIC_CLASSES = 'academic-classes.view';
    case CREATE_ACADEMIC_CLASSES = 'academic-classes.create';
    case EDIT_ACADEMIC_CLASSES = 'academic-classes.edit';
    case DELETE_ACADEMIC_CLASSES = 'academic-classes.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ACADEMIC_CLASSES => 'View academic classes assigned to a session',
            self::CREATE_ACADEMIC_CLASSES => 'Assign classes to an academic session',
            self::EDIT_ACADEMIC_CLASSES => 'Edit academic class assignments within a session',
            self::DELETE_ACADEMIC_CLASSES => 'Remove classes from an academic session',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_ACADEMIC_CLASSES,
            self::CREATE_ACADEMIC_CLASSES,
            self::EDIT_ACADEMIC_CLASSES,
            self::DELETE_ACADEMIC_CLASSES => ModuleEnum::CLASS_MANAGEMENT,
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
