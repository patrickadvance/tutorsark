<?php

namespace App\Modules\School\ClassManagement\Policies;

use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;

class AcademicClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AcademicClassPermissions::VIEW_ACADEMIC_CLASSES->value);
    }

    public function view(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(AcademicClassPermissions::VIEW_ACADEMIC_CLASSES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(AcademicClassPermissions::CREATE_ACADEMIC_CLASSES->value);
    }

    public function update(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(AcademicClassPermissions::EDIT_ACADEMIC_CLASSES->value);
    }

    public function delete(User $user, AcademicClass $academicClass): bool
    {
        return false;
    }

    public function restore(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(AcademicClassPermissions::CREATE_ACADEMIC_CLASSES->value);
    }

    public function forceDelete(User $user, AcademicClass $academicClass): bool
    {
        return false;
    }
}
