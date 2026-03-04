<?php

namespace App\Modules\School\StaffManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\StaffProfile;

class StaffProfilePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_STAFF->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, StaffProfile $staffProfile): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_STAFF->value);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_STAFF->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, StaffProfile $staffProfile): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_STAFF->value);
    }

}
