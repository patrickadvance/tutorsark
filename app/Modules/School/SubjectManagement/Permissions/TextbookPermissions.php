<?php

namespace App\Modules\School\SubjectManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TextbookPermissions: string implements ModelPermission
{
    case VIEW_TEXTBOOKS = 'textbooks.view';
    case CREATE_TEXTBOOKS = 'textbooks.create';
    case EDIT_TEXTBOOKS = 'textbooks.edit';
    case DELETE_TEXTBOOKS = 'textbooks.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TEXTBOOKS => 'View textbooks',
            self::CREATE_TEXTBOOKS => 'Add new textbooks',
            self::EDIT_TEXTBOOKS => 'Edit existing textbooks',
            self::DELETE_TEXTBOOKS => 'Delete textbooks',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_TEXTBOOKS,
            self::CREATE_TEXTBOOKS,
            self::EDIT_TEXTBOOKS,
            self::DELETE_TEXTBOOKS => ModuleEnum::SUBJECT_MANAGEMENT,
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
