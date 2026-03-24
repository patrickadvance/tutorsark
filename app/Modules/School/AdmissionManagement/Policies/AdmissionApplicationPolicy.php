<?php

namespace App\Modules\School\AdmissionManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;

class AdmissionApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ADMISSIONS->value);
    }

    public function view(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ADMISSIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::CREATE_ADMISSIONS->value);
    }

    public function update(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(PermissionEnum::EDIT_ADMISSIONS->value);
    }

    public function delete(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(PermissionEnum::DELETE_ADMISSIONS->value);
    }

    public function review(User $user, AdmissionApplication $application): bool
    {
        return $user->hasPermissionTo(PermissionEnum::REVIEW_ADMISSIONS->value);
    }
}
