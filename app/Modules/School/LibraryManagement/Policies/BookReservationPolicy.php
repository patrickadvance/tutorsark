<?php

namespace App\Modules\School\LibraryManagement\Policies;

use App\Models\User;
use App\Modules\School\LibraryManagement\Models\BookReservation;
use App\Modules\School\LibraryManagement\Permissions\BookReservationPermissions;

class BookReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(BookReservationPermissions::VIEW_BOOK_RESERVATIONS->value);
    }

    public function view(User $user, BookReservation $reservation): bool
    {
        return $user->can(BookReservationPermissions::VIEW_BOOK_RESERVATIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(BookReservationPermissions::CREATE_BOOK_RESERVATIONS->value);
    }

    public function cancel(User $user, BookReservation $reservation): bool
    {
        return $user->can(BookReservationPermissions::CANCEL_BOOK_RESERVATIONS->value);
    }

    public function forceDelete(User $user, BookReservation $reservation): bool
    {
        return false;
    }
}
