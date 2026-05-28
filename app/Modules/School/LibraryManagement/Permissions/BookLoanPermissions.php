<?php

namespace App\Modules\School\LibraryManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum BookLoanPermissions: string implements ModelPermission
{
    case VIEW_BOOK_LOANS   = 'book-loans.view';
    case ISSUE_BOOK_LOANS  = 'book-loans.issue';
    case RETURN_BOOK_LOANS = 'book-loans.return';
    case WAIVE_FINE        = 'book-loans.waive-fine';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_BOOK_LOANS   => 'View book loans',
            self::ISSUE_BOOK_LOANS  => 'Issue books to members',
            self::RETURN_BOOK_LOANS => 'Process book returns',
            self::WAIVE_FINE        => 'Waive overdue fines',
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
