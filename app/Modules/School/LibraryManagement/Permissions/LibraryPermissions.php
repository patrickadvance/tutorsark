<?php

namespace App\Modules\School\LibraryManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum LibraryPermissions: string implements ModelPermission
{
    case VIEW_LIBRARIES   = 'libraries.view';
    case CREATE_LIBRARIES = 'libraries.create';
    case EDIT_LIBRARIES   = 'libraries.edit';
    case DELETE_LIBRARIES = 'libraries.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_LIBRARIES   => 'View libraries',
            self::CREATE_LIBRARIES => 'Create new libraries',
            self::EDIT_LIBRARIES   => 'Edit existing libraries',
            self::DELETE_LIBRARIES => 'Delete libraries',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::LIBRARY_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return false;
    }
}
