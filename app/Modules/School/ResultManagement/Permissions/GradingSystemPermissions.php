<?php

namespace App\Modules\School\ResultManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum GradingSystemPermissions: string implements ModelPermission
{
    case VIEW_GRADING_SYSTEMS = 'grading-systems.view';
    case CREATE_GRADING_SYSTEMS = 'grading-systems.create';
    case EDIT_GRADING_SYSTEMS = 'grading-systems.edit';
    case DELETE_GRADING_SYSTEMS = 'grading-systems.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_GRADING_SYSTEMS => 'View grading systems and scales',
            self::CREATE_GRADING_SYSTEMS => 'Create new grading systems',
            self::EDIT_GRADING_SYSTEMS => 'Edit existing grading systems',
            self::DELETE_GRADING_SYSTEMS => 'Delete grading systems',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_GRADING_SYSTEMS,
            self::CREATE_GRADING_SYSTEMS,
            self::EDIT_GRADING_SYSTEMS,
            self::DELETE_GRADING_SYSTEMS => ModuleEnum::RESULT_MANAGEMENT,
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
