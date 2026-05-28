<?php

namespace App\Modules\School\LibraryManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum BookPermissions: string implements ModelPermission
{
    case VIEW_BOOKS   = 'books.view';
    case CREATE_BOOKS = 'books.create';
    case EDIT_BOOKS   = 'books.edit';
    case DELETE_BOOKS = 'books.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_BOOKS   => 'View books',
            self::CREATE_BOOKS => 'Create new books',
            self::EDIT_BOOKS   => 'Edit existing books',
            self::DELETE_BOOKS => 'Delete books',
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
