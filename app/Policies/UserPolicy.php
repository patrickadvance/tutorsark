<?php

namespace App\Policies;

use App\Modules\School\UserManagement\Permissions\UserPermissions;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(UserPermissions::VIEW_USERS->value);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasPermissionTo(UserPermissions::VIEW_USERS->value);
    }

    public function toggleActive(User $user, User $model): bool
    {
        if ((int) $user->id === (int) $model->id) {
            return false;
        }

        return $user->hasPermissionTo(UserPermissions::EDIT_USERS->value);
    }

    public function impersonate(User $user, User $model): bool
    {
        if ((int) $user->id === (int) $model->id) {
            return false;
        }

        return $user->hasPermissionTo(UserPermissions::IMPERSONATE_USERS->value);
    }

    public function assignRole(User $user, User $model): bool
    {
        return $user->hasPermissionTo(UserPermissions::EDIT_USERS->value);
    }
}
