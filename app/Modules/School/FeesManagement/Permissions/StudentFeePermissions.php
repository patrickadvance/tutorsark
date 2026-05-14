<?php

namespace App\Modules\School\FeesManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum StudentFeePermissions: string implements ModelPermission
{
    case VIEW_STUDENT_FEES = 'student-fees.view';
    case CREATE_STUDENT_FEES = 'student-fees.create';
    case EDIT_STUDENT_FEES = 'student-fees.edit';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_STUDENT_FEES => 'View student fee assignments',
            self::CREATE_STUDENT_FEES => 'Assign fees to students',
            self::EDIT_STUDENT_FEES => 'Edit student fee assignments',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_STUDENT_FEES,
            self::CREATE_STUDENT_FEES,
            self::EDIT_STUDENT_FEES => ModuleEnum::FEES_MANAGEMENT,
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
