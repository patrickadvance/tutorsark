<?php

namespace App\Modules\School\HostelManagement\Policies;

use App\Models\User;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use App\Modules\School\HostelManagement\Permissions\HostelRoomPermissions;

class HostelRoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(HostelRoomPermissions::VIEW_HOSTEL_ROOMS->value);
    }

    public function view(User $user, HostelRoom $hostelRoom): bool
    {
        return $user->can(HostelRoomPermissions::VIEW_HOSTEL_ROOMS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(HostelRoomPermissions::CREATE_HOSTEL_ROOMS->value);
    }

    public function update(User $user, HostelRoom $hostelRoom): bool
    {
        return $user->can(HostelRoomPermissions::EDIT_HOSTEL_ROOMS->value);
    }

    public function delete(User $user, HostelRoom $hostelRoom): bool
    {
        return $user->can(HostelRoomPermissions::DELETE_HOSTEL_ROOMS->value);
    }

    public function restore(User $user, HostelRoom $hostelRoom): bool
    {
        return $user->can(HostelRoomPermissions::EDIT_HOSTEL_ROOMS->value);
    }

    public function forceDelete(User $user, HostelRoom $hostelRoom): bool
    {
        return false;
    }
}
