<?php

namespace App\Modules\School\HostelManagement\Policies;

use App\Models\User;
use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Permissions\HostelPermissions;

class HostelPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(HostelPermissions::VIEW_HOSTELS->value);
    }

    public function view(User $user, Hostel $hostel): bool
    {
        return $user->can(HostelPermissions::VIEW_HOSTELS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(HostelPermissions::CREATE_HOSTELS->value);
    }

    public function update(User $user, Hostel $hostel): bool
    {
        return $user->can(HostelPermissions::EDIT_HOSTELS->value);
    }

    public function delete(User $user, Hostel $hostel): bool
    {
        return $user->can(HostelPermissions::DELETE_HOSTELS->value);
    }

    public function restore(User $user, Hostel $hostel): bool
    {
        return $user->can(HostelPermissions::EDIT_HOSTELS->value);
    }

    public function forceDelete(User $user, Hostel $hostel): bool
    {
        return false;
    }
}
