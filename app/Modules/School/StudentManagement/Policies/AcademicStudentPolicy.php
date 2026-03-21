<?php

namespace App\Modules\School\StudentManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\StudentManagement\Models\AcademicStudent;

class AcademicStudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_STUDENTS->value);
    }

    public function view(User $user, AcademicStudent $academicStudent): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_STUDENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_STUDENTS->value);
    }

    public function update(User $user, AcademicStudent $academicStudent): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_STUDENTS->value);
    }

    public function delete(User $user, AcademicStudent $academicStudent): bool
    {
        return $user->hasPermissionTo(PermissionEnum::DELETE_STUDENTS->value);
    }
}
