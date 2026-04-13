<?php

namespace App\Modules\School\ClassManagement\Policies;

use App\Modules\School\ClassManagement\Permissions\ClassRoomPermissions;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\ClassRoom;

class ClassRoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(ClassRoomPermissions::VIEW_CLASS_ROOMS->value);
    }

    public function view(User $user, ClassRoom $classRoom): bool
    {
        return $user->hasPermissionTo(ClassRoomPermissions::VIEW_CLASS_ROOMS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(ClassRoomPermissions::CREATE_CLASS_ROOMS->value);
    }

    public function update(User $user, ClassRoom $classRoom): bool
    {
        return $user->hasPermissionTo(ClassRoomPermissions::EDIT_CLASS_ROOMS->value);
    }

    public function delete(User $user, ClassRoom $classRoom): bool
    {
        return $user->hasPermissionTo(ClassRoomPermissions::DELETE_CLASS_ROOMS->value);
    }

    public function restore(User $user, ClassRoom $classRoom): bool
    {
        return $user->hasPermissionTo(ClassRoomPermissions::CREATE_CLASS_ROOMS->value);
    }

    public function forceDelete(User $user, ClassRoom $classRoom): bool
    {
        return false;
    }
}
