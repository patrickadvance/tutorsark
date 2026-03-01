<?php

namespace App\Modules\School\SessionManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\SessionManagement\Models\AcademicClass;

class AcademicClassPolicy
{
    /**
     * Determine whether the user can view any academic classes.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ACADEMIC_CLASSES->value);
    }

    /**
     * Determine whether the user can view the academic class.
     */
    public function view(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ACADEMIC_CLASSES->value);
    }

    /**
     * Determine whether the user can assign a class to a session.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_ACADEMIC_CLASSES->value);
    }

    /**
     * Determine whether the user can update the academic class.
     */
    public function update(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_ACADEMIC_CLASSES->value);
    }

    /**
     * Determine whether the user can remove the academic class from a session.
     */
    public function delete(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::DELETE_ACADEMIC_CLASSES->value);
    }

    /**
     * Determine whether the user can restore the academic class.
     */
    public function restore(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_ACADEMIC_CLASSES->value);
    }

    /**
     * Permanent deletion is not permitted.
     */
    public function forceDelete(User $user, AcademicClass $academicClass): bool
    {
        return false;
    }
}

