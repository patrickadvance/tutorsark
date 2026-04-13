<?php

namespace App\Modules\School\ResultManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum StudentResultPermissions: string implements ModulePermission
{
    case VIEW_STUDENT_RESULTS   = 'student-results.view';
    case CREATE_STUDENT_RESULTS = 'student-results.create';
    case EDIT_STUDENT_RESULTS   = 'student-results.edit';
    case DELETE_STUDENT_RESULTS = 'student-results.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_STUDENT_RESULTS   => 'View student results',
            self::CREATE_STUDENT_RESULTS => 'Create student results',
            self::EDIT_STUDENT_RESULTS   => 'Edit student results',
            self::DELETE_STUDENT_RESULTS => 'Delete student results',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::RESULT_MANAGEMENT;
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
