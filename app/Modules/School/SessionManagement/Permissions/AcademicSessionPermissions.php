<?php

namespace App\Modules\School\SessionManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum AcademicSessionPermissions: string implements ModelPermission
{
    case VIEW_ACADEMIC_SESSIONS = 'academic-sessions.view';
    case CREATE_ACADEMIC_SESSIONS = 'academic-sessions.create';
    case EDIT_ACADEMIC_SESSIONS = 'academic-sessions.edit';
    case DELETE_ACADEMIC_SESSIONS = 'academic-sessions.delete';
    case ACTIVATE_ACADEMIC_SESSIONS = 'academic-sessions.activate';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ACADEMIC_SESSIONS => 'View academic sessions',
            self::CREATE_ACADEMIC_SESSIONS => 'Create new academic sessions',
            self::EDIT_ACADEMIC_SESSIONS => 'Edit existing academic sessions',
            self::DELETE_ACADEMIC_SESSIONS => 'Delete academic sessions',
            self::ACTIVATE_ACADEMIC_SESSIONS => 'Set the active academic session',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_ACADEMIC_SESSIONS,
            self::CREATE_ACADEMIC_SESSIONS,
            self::EDIT_ACADEMIC_SESSIONS,
            self::DELETE_ACADEMIC_SESSIONS,
            self::ACTIVATE_ACADEMIC_SESSIONS => ModuleEnum::SESSION_MANAGEMENT,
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
