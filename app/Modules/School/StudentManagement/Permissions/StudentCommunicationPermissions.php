<?php

namespace App\Modules\School\StudentManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum StudentCommunicationPermissions: string implements ModelPermission
{
    case VIEW_STUDENT_COMMUNICATIONS = 'student-communications.view';
    case EDIT_STUDENT_COMMUNICATIONS = 'student-communications.edit';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_STUDENT_COMMUNICATIONS => 'View student communication records',
            self::EDIT_STUDENT_COMMUNICATIONS => 'Manage student communications',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_STUDENT_COMMUNICATIONS,
            self::EDIT_STUDENT_COMMUNICATIONS => ModuleEnum::STUDENT_MANAGEMENT,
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
