<?php

namespace App\Modules\School\LibraryManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum BookReservationPermissions: string implements ModelPermission
{
    case VIEW_BOOK_RESERVATIONS   = 'book-reservations.view';
    case CREATE_BOOK_RESERVATIONS = 'book-reservations.create';
    case CANCEL_BOOK_RESERVATIONS = 'book-reservations.cancel';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_BOOK_RESERVATIONS   => 'View book reservations',
            self::CREATE_BOOK_RESERVATIONS => 'Create book reservations',
            self::CANCEL_BOOK_RESERVATIONS => 'Cancel book reservations',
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
