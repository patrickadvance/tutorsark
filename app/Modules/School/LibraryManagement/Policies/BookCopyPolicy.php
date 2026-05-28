<?php

namespace App\Modules\School\LibraryManagement\Policies;

use App\Models\User;
use App\Modules\School\LibraryManagement\Models\BookCopy;
use App\Modules\School\LibraryManagement\Permissions\BookCopyPermissions;

class BookCopyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(BookCopyPermissions::VIEW_BOOK_COPIES->value);
    }

    public function view(User $user, BookCopy $copy): bool
    {
        return $user->can(BookCopyPermissions::VIEW_BOOK_COPIES->value);
    }

    public function create(User $user): bool
    {
        return $user->can(BookCopyPermissions::CREATE_BOOK_COPIES->value);
    }

    public function update(User $user, BookCopy $copy): bool
    {
        return $user->can(BookCopyPermissions::EDIT_BOOK_COPIES->value);
    }

    public function delete(User $user, BookCopy $copy): bool
    {
        return $user->can(BookCopyPermissions::DELETE_BOOK_COPIES->value);
    }

    public function restore(User $user, BookCopy $copy): bool
    {
        return $user->can(BookCopyPermissions::EDIT_BOOK_COPIES->value);
    }

    public function forceDelete(User $user, BookCopy $copy): bool
    {
        return false;
    }
}
