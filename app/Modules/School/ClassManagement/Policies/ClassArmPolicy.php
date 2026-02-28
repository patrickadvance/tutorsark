<?php

namespace App\Modules\School\ClassManagement\Policies;

use App\Models\User;
use App\Modules\School\ClassManagement\Models\ClassArm;

class ClassArmPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('class_arms.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo('class_arms.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('class_arms.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo('class_arms.edit');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo('class_arms.delete');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo('class_arms.create');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ClassArm $classArm): bool
    {
        return false;
    }
}
