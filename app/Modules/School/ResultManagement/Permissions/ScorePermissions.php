<?php

namespace App\Modules\School\ResultManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum ScorePermissions: string implements ModelPermission
{
    case VIEW_SCORES = 'scores.view';
    case CREATE_SCORES = 'scores.create';
    case EDIT_SCORES = 'scores.edit';
    case DELETE_SCORES = 'scores.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SCORES => 'View student scores',
            self::CREATE_SCORES => 'Enter student scores',
            self::EDIT_SCORES => 'Edit existing student scores',
            self::DELETE_SCORES => 'Delete student score records',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_SCORES,
            self::CREATE_SCORES,
            self::EDIT_SCORES,
            self::DELETE_SCORES => ModuleEnum::RESULT_MANAGEMENT,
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
