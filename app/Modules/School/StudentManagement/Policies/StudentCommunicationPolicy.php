<?php

namespace App\Modules\School\StudentManagement\Policies;

use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use App\Models\User;
use App\Modules\School\StudentManagement\Models\StudentCommunication;

class StudentCommunicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(StudentCommunicationPermissions::VIEW_STUDENT_COMMUNICATIONS->value);
    }

    public function view(User $user, StudentCommunication $communication): bool
    {
        return $user->hasPermissionTo(StudentCommunicationPermissions::VIEW_STUDENT_COMMUNICATIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS->value);
    }

    public function update(User $user, StudentCommunication $communication): bool
    {
        return $user->hasPermissionTo(StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS->value);
    }

    public function delete(User $user, StudentCommunication $communication): bool
    {
        return $user->hasPermissionTo(StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS->value);
    }
}
