<?php

namespace App\Modules\School\ClassManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;

class AcademicClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ACADEMIC_CLASSES->value);
    }

    public function view(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ACADEMIC_CLASSES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_ACADEMIC_CLASSES->value);
    }

    public function update(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_ACADEMIC_CLASSES->value);
    }

    public function delete(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::DELETE_ACADEMIC_CLASSES->value);
    }

    public function restore(User $user, AcademicClass $academicClass): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_ACADEMIC_CLASSES->value);
    }

    public function forceDelete(User $user, AcademicClass $academicClass): bool
    {
        return false;
    }
}
