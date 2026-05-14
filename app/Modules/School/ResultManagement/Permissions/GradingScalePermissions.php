<?php

namespace App\Modules\School\ResultManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum GradingScalePermissions: string implements ModelPermission
{
    case VIEW_GRADING_SCALES   = 'grading-scales.view';
    case CREATE_GRADING_SCALES = 'grading-scales.create';
    case EDIT_GRADING_SCALES   = 'grading-scales.edit';
    case DELETE_GRADING_SCALES = 'grading-scales.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_GRADING_SCALES   => 'View grading scales',
            self::CREATE_GRADING_SCALES => 'Create grading scales',
            self::EDIT_GRADING_SCALES   => 'Edit grading scales',
            self::DELETE_GRADING_SCALES => 'Delete grading scales',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_GRADING_SCALES,
            self::CREATE_GRADING_SCALES,
            self::EDIT_GRADING_SCALES,
            self::DELETE_GRADING_SCALES => ModuleEnum::RESULT_MANAGEMENT,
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
