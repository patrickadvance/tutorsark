<?php

namespace App\Modules\School\LibraryManagement\Policies;

use App\Models\User;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Permissions\BookPermissions;

class BookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(BookPermissions::VIEW_BOOKS->value);
    }

    public function view(User $user, Book $book): bool
    {
        return $user->can(BookPermissions::VIEW_BOOKS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(BookPermissions::CREATE_BOOKS->value);
    }

    public function update(User $user, Book $book): bool
    {
        return $user->can(BookPermissions::EDIT_BOOKS->value);
    }

    public function delete(User $user, Book $book): bool
    {
        return $user->can(BookPermissions::DELETE_BOOKS->value);
    }

    public function restore(User $user, Book $book): bool
    {
        return $user->can(BookPermissions::EDIT_BOOKS->value);
    }

    public function forceDelete(User $user, Book $book): bool
    {
        return false;
    }
}
