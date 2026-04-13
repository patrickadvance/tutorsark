<?php

namespace App\Modules\School\ClassManagement\Policies;

use App\Modules\School\ClassManagement\Permissions\ClassArmPermissions;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\ClassArm;

class ClassArmPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(ClassArmPermissions::VIEW_CLASS_ARMS->value);
    }

    public function view(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo(ClassArmPermissions::VIEW_CLASS_ARMS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(ClassArmPermissions::CREATE_CLASS_ARMS->value);
    }

    public function update(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo(ClassArmPermissions::EDIT_CLASS_ARMS->value);
    }

    public function delete(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo(ClassArmPermissions::DELETE_CLASS_ARMS->value);
    }

    public function restore(User $user, ClassArm $classArm): bool
    {
        return $user->hasPermissionTo(ClassArmPermissions::CREATE_CLASS_ARMS->value);
    }

    public function forceDelete(User $user, ClassArm $classArm): bool
    {
        return false;
    }
}
