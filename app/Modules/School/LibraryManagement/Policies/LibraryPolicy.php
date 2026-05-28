<?php

namespace App\Modules\School\LibraryManagement\Policies;

use App\Models\User;
use App\Modules\School\LibraryManagement\Models\Library;
use App\Modules\School\LibraryManagement\Permissions\LibraryPermissions;

class LibraryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(LibraryPermissions::VIEW_LIBRARIES->value);
    }

    public function view(User $user, Library $library): bool
    {
        return $user->can(LibraryPermissions::VIEW_LIBRARIES->value);
    }

    public function create(User $user): bool
    {
        return $user->can(LibraryPermissions::CREATE_LIBRARIES->value);
    }

    public function update(User $user, Library $library): bool
    {
        return $user->can(LibraryPermissions::EDIT_LIBRARIES->value);
    }

    public function delete(User $user, Library $library): bool
    {
        return $user->can(LibraryPermissions::DELETE_LIBRARIES->value);
    }

    public function restore(User $user, Library $library): bool
    {
        return $user->can(LibraryPermissions::EDIT_LIBRARIES->value);
    }

    public function forceDelete(User $user, Library $library): bool
    {
        return false;
    }
}
