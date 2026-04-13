<?php

namespace App\Modules\School\StudentManagement\Policies;

use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Models\User;
use App\Modules\School\StudentManagement\Models\AcademicStudent;

class AcademicStudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS->value);
    }

    public function view(User $user, AcademicStudent $academicStudent): bool
    {
        return $user->hasPermissionTo(AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(AcademicStudentPermissions::CREATE_ACADEMIC_STUDENTS->value);
    }

    public function update(User $user, AcademicStudent $academicStudent): bool
    {
        return $user->hasPermissionTo(AcademicStudentPermissions::EDIT_ACADEMIC_STUDENTS->value);
    }

    public function delete(User $user, AcademicStudent $academicStudent): bool
    {
        return $user->hasPermissionTo(AcademicStudentPermissions::DELETE_ACADEMIC_STUDENTS->value);
    }
}
