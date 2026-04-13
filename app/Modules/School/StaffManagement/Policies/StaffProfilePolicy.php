<?php

namespace App\Modules\School\StaffManagement\Policies;

use App\Modules\School\StaffManagement\Permissions\StaffProfilePermissions;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\StaffProfile;

class StaffProfilePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StaffProfilePermissions::VIEW_STAFF_PROFILES->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, StaffProfile $staffProfile): bool
    {
        return $user->hasPermissionTo(StaffProfilePermissions::VIEW_STAFF_PROFILES->value);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo(StaffProfilePermissions::CREATE_STAFF_PROFILES->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, StaffProfile $staffProfile): bool
    {
        return $user->hasPermissionTo(StaffProfilePermissions::EDIT_STAFF_PROFILES->value);
    }

}
