<?php

namespace App\Modules\School\StaffManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\Department;

class DepartmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_DEPARTMENTS->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Department $department): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_DEPARTMENTS->value);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_DEPARTMENTS->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Department $department): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_DEPARTMENTS->value);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Department $department): bool
    {
        return $user->hasPermissionTo(PermissionEnum::DELETE_DEPARTMENTS->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Department $department): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_DEPARTMENTS->value);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Department $department): bool
    {
        return $user->hasPermissionTo(PermissionEnum::DELETE_DEPARTMENTS->value);
    }
}
