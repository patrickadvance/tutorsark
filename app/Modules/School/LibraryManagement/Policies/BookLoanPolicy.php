<?php

namespace App\Modules\School\LibraryManagement\Policies;

use App\Models\User;
use App\Modules\School\LibraryManagement\Models\BookLoan;
use App\Modules\School\LibraryManagement\Permissions\BookLoanPermissions;

class BookLoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(BookLoanPermissions::VIEW_BOOK_LOANS->value);
    }

    public function view(User $user, BookLoan $loan): bool
    {
        return $user->can(BookLoanPermissions::VIEW_BOOK_LOANS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(BookLoanPermissions::ISSUE_BOOK_LOANS->value);
    }

    public function return(User $user, BookLoan $loan): bool
    {
        return $user->can(BookLoanPermissions::RETURN_BOOK_LOANS->value);
    }

    public function waiveFine(User $user, BookLoan $loan): bool
    {
        return $user->can(BookLoanPermissions::WAIVE_FINE->value);
    }

    public function forceDelete(User $user, BookLoan $loan): bool
    {
        return false;
    }
}
