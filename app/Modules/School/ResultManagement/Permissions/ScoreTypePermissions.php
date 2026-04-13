<?php

namespace App\Modules\School\ResultManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum ScoreTypePermissions: string implements ModulePermission
{
    case VIEW_SCORE_TYPES = 'score-types.view';
    case CREATE_SCORE_TYPES = 'score-types.create';
    case EDIT_SCORE_TYPES = 'score-types.edit';
    case DELETE_SCORE_TYPES = 'score-types.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SCORE_TYPES => 'View score types and categories',
            self::CREATE_SCORE_TYPES => 'Create new score types',
            self::EDIT_SCORE_TYPES => 'Edit existing score types',
            self::DELETE_SCORE_TYPES => 'Delete score types',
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
