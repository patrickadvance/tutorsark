<?php

namespace App\Modules\School\SessionManagement\Policies;

use App\Modules\School\SessionManagement\Permissions\AcademicSessionPermissions;
use App\Models\User;
use App\Modules\School\SessionManagement\Models\AcademicSession;

class AcademicSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AcademicSessionPermissions::VIEW_ACADEMIC_SESSIONS->value);
    }

    public function view(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo(AcademicSessionPermissions::VIEW_ACADEMIC_SESSIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(AcademicSessionPermissions::CREATE_ACADEMIC_SESSIONS->value);
    }

    public function update(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo(AcademicSessionPermissions::EDIT_ACADEMIC_SESSIONS->value);
    }

    public function delete(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo(AcademicSessionPermissions::DELETE_ACADEMIC_SESSIONS->value);
    }

    public function restore(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo(AcademicSessionPermissions::CREATE_ACADEMIC_SESSIONS->value);
    }

    public function forceDelete(User $user, AcademicSession $academicSession): bool
    {
        return false;
    }

    public function activate(User $user, AcademicSession $academicSession): bool
    {
        return $user->hasPermissionTo(AcademicSessionPermissions::ACTIVATE_ACADEMIC_SESSIONS->value);
    }
}

