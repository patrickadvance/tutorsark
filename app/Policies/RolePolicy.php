<?php

namespace App\Policies;

use App\Modules\School\AuthorizationManagement\Permissions\RolePermissions;
use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(RolePermissions::VIEW_ROLES->value);
    }

    public function view(User $user, Role $role): bool
    {
        return $user->hasPermissionTo(RolePermissions::VIEW_ROLES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(RolePermissions::CREATE_ROLES->value);
    }

    public function update(User $user, Role $role): bool
    {
        if ($role->is_system) {
            return false;
        }

        return $user->hasPermissionTo(RolePermissions::EDIT_ROLES->value);
    }

    public function delete(User $user, Role $role): bool
    {
        if ($role->is_system) {
            return false;
        }

        return $user->hasPermissionTo(RolePermissions::DELETE_ROLES->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Role $role): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Role $role): bool
    {
        return false;
    }
}
