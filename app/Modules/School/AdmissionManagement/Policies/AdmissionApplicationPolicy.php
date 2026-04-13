<?php

namespace App\Modules\School\AdmissionManagement\Policies;

use App\Modules\School\AdmissionManagement\Permissions\AdmissionApplicationPermissions;
use App\Models\User;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;

class AdmissionApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AdmissionApplicationPermissions::VIEW_ADMISSION_APPLICATIONS->value);
    }

    public function view(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(AdmissionApplicationPermissions::VIEW_ADMISSION_APPLICATIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(AdmissionApplicationPermissions::CREATE_ADMISSION_APPLICATIONS->value);
    }

    public function update(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(AdmissionApplicationPermissions::EDIT_ADMISSION_APPLICATIONS->value);
    }

    public function delete(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(AdmissionApplicationPermissions::DELETE_ADMISSION_APPLICATIONS->value);
    }

    public function review(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(AdmissionApplicationPermissions::REVIEW_ADMISSION_APPLICATIONS->value);
    }
}
