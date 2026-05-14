<?php

namespace App\Modules\School\StudentManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum StudentProfilePermissions: string implements ModelPermission
{
    case VIEW_STUDENT_PROFILES = 'student-profiles.view';
    case CREATE_STUDENT_PROFILES = 'student-profiles.create';
    case EDIT_STUDENT_PROFILES = 'student-profiles.edit';
    case DELETE_STUDENT_PROFILES = 'student-profiles.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_STUDENT_PROFILES => 'View student profiles and information',
            self::CREATE_STUDENT_PROFILES => 'Create new student profiles',
            self::EDIT_STUDENT_PROFILES => 'Edit student profile information',
            self::DELETE_STUDENT_PROFILES => 'Delete student profiles',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_STUDENT_PROFILES,
            self::CREATE_STUDENT_PROFILES,
            self::EDIT_STUDENT_PROFILES,
            self::DELETE_STUDENT_PROFILES => ModuleEnum::STUDENT_MANAGEMENT,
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
