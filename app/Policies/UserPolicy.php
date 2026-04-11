<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('users.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        return $user->hasPermissionTo('users.view');
    }

    /**
     * Determine whether the user can toggle the school-level active status.
     */
    public function toggleActive(User $user, User $model): bool
    {
        // Cannot deactivate yourself
        if ((int) $user->id === (int) $model->id) {
            return false;
        }

        return $user->hasPermissionTo('users.edit');
    }

    /**
     * Determine whether the user can impersonate another user.
     */
    public function impersonate(User $user, User $model): bool
    {
        // Cannot impersonate yourself
        if ((int) $user->id === (int) $model->id) {
            return false;
        }

        return $user->hasPermissionTo('users.impersonate');
    }
}
