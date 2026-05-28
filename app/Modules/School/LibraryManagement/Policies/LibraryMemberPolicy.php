<?php

namespace App\Modules\School\LibraryManagement\Policies;

use App\Models\User;
use App\Modules\School\LibraryManagement\Models\LibraryMember;
use App\Modules\School\LibraryManagement\Permissions\LibraryMemberPermissions;

class LibraryMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(LibraryMemberPermissions::VIEW_LIBRARY_MEMBERS->value);
    }

    public function view(User $user, LibraryMember $member): bool
    {
        return $user->can(LibraryMemberPermissions::VIEW_LIBRARY_MEMBERS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(LibraryMemberPermissions::CREATE_LIBRARY_MEMBERS->value);
    }

    public function update(User $user, LibraryMember $member): bool
    {
        return $user->can(LibraryMemberPermissions::EDIT_LIBRARY_MEMBERS->value);
    }

    public function delete(User $user, LibraryMember $member): bool
    {
        return $user->can(LibraryMemberPermissions::DELETE_LIBRARY_MEMBERS->value);
    }

    public function restore(User $user, LibraryMember $member): bool
    {
        return $user->can(LibraryMemberPermissions::EDIT_LIBRARY_MEMBERS->value);
    }

    public function forceDelete(User $user, LibraryMember $member): bool
    {
        return false;
    }
}
