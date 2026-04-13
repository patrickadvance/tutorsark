<?php

namespace App\Policies;

use App\Modules\School\AuthorizationManagement\Permissions\PermissionPermissions;
use App\Models\Permission;
use App\Models\User;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionPermissions::VIEW_PERMISSIONS->value);
    }

    public function view(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo(PermissionPermissions::VIEW_PERMISSIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionPermissions::CREATE_PERMISSIONS->value);
    }

    public function update(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo(PermissionPermissions::EDIT_PERMISSIONS->value);
    }

    public function delete(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo(PermissionPermissions::DELETE_PERMISSIONS->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Permission $permission): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Permission $permission): bool
    {
        return false;
    }
}
