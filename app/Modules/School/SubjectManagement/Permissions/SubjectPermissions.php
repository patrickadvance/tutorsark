<?php

namespace App\Modules\School\SubjectManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum SubjectPermissions: string implements ModelPermission
{
    case VIEW_SUBJECTS = 'subjects.view';
    case CREATE_SUBJECTS = 'subjects.create';
    case EDIT_SUBJECTS = 'subjects.edit';
    case DELETE_SUBJECTS = 'subjects.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SUBJECTS => 'View subjects',
            self::CREATE_SUBJECTS => 'Create new subjects',
            self::EDIT_SUBJECTS => 'Edit existing subjects',
            self::DELETE_SUBJECTS => 'Delete subjects',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_SUBJECTS,
            self::CREATE_SUBJECTS,
            self::EDIT_SUBJECTS,
            self::DELETE_SUBJECTS => ModuleEnum::SUBJECT_MANAGEMENT,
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
