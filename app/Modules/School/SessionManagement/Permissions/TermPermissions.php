<?php

namespace App\Modules\School\SessionManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TermPermissions: string implements ModelPermission
{
    case VIEW_TERMS = 'terms.view';
    case CREATE_TERMS = 'terms.create';
    case EDIT_TERMS = 'terms.edit';
    case DELETE_TERMS = 'terms.delete';
    case ACTIVATE_TERMS = 'terms.activate';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TERMS => 'View terms within a session',
            self::CREATE_TERMS => 'Create new terms',
            self::EDIT_TERMS => 'Edit existing terms',
            self::DELETE_TERMS => 'Delete terms',
            self::ACTIVATE_TERMS => 'Set the active term',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_TERMS,
            self::CREATE_TERMS,
            self::EDIT_TERMS,
            self::DELETE_TERMS,
            self::ACTIVATE_TERMS => ModuleEnum::SESSION_MANAGEMENT,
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
