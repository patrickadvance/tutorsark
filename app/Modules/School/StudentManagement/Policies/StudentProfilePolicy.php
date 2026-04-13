<?php

namespace App\Modules\School\StudentManagement\Policies;

use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Models\User;
use App\Modules\School\StudentManagement\Models\StudentProfile;

class StudentProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StudentProfilePermissions::VIEW_STUDENT_PROFILES->value);
    }

    public function view(User $user, StudentProfile $studentProfile): bool
    {
        return $user->hasPermissionTo(StudentProfilePermissions::VIEW_STUDENT_PROFILES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(StudentProfilePermissions::CREATE_STUDENT_PROFILES->value);
    }

    public function update(User $user, StudentProfile $studentProfile): bool
    {
        return $user->hasPermissionTo(StudentProfilePermissions::EDIT_STUDENT_PROFILES->value);
    }

    public function delete(User $user, StudentProfile $studentProfile): bool
    {
        return $user->hasPermissionTo(StudentProfilePermissions::DELETE_STUDENT_PROFILES->value);
    }
}
