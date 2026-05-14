<?php

namespace App\Modules\School\StudentManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum GuardianPermissions: string implements ModelPermission
{
    case VIEW_GUARDIANS = 'guardians.view';
    case EDIT_GUARDIANS = 'guardians.edit';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_GUARDIANS => 'View student guardian information',
            self::EDIT_GUARDIANS => 'Edit student guardian information',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_GUARDIANS,
            self::EDIT_GUARDIANS => ModuleEnum::STUDENT_MANAGEMENT,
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
