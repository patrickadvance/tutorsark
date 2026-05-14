<?php

namespace App\Modules\School\SubjectManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum SubjectAllocationPermissions: string implements ModelPermission
{
    case VIEW_SUBJECT_ALLOCATIONS = 'subject-allocations.view';
    case CREATE_SUBJECT_ALLOCATIONS = 'subject-allocations.create';
    case EDIT_SUBJECT_ALLOCATIONS = 'subject-allocations.edit';
    case DELETE_SUBJECT_ALLOCATIONS = 'subject-allocations.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SUBJECT_ALLOCATIONS => 'View subject allocations to classes',
            self::CREATE_SUBJECT_ALLOCATIONS => 'Allocate subjects to classes',
            self::EDIT_SUBJECT_ALLOCATIONS => 'Edit subject allocations',
            self::DELETE_SUBJECT_ALLOCATIONS => 'Remove subject allocations',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_SUBJECT_ALLOCATIONS,
            self::CREATE_SUBJECT_ALLOCATIONS,
            self::EDIT_SUBJECT_ALLOCATIONS,
            self::DELETE_SUBJECT_ALLOCATIONS => ModuleEnum::SUBJECT_MANAGEMENT,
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
