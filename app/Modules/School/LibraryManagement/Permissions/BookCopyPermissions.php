<?php

namespace App\Modules\School\LibraryManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum BookCopyPermissions: string implements ModelPermission
{
    case VIEW_BOOK_COPIES   = 'book-copies.view';
    case CREATE_BOOK_COPIES = 'book-copies.create';
    case EDIT_BOOK_COPIES   = 'book-copies.edit';
    case DELETE_BOOK_COPIES = 'book-copies.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_BOOK_COPIES   => 'View book copies',
            self::CREATE_BOOK_COPIES => 'Create new book copies',
            self::EDIT_BOOK_COPIES   => 'Edit existing book copies',
            self::DELETE_BOOK_COPIES => 'Delete book copies',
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
