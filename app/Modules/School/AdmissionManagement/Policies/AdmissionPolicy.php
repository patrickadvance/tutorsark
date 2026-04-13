<?php

namespace App\Modules\School\AdmissionManagement\Policies;

use App\Modules\School\AdmissionManagement\Permissions\AdmissionPermissions;
use App\Models\User;
use App\Modules\School\AdmissionManagement\Models\Admission;

class AdmissionPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(AdmissionPermissions::VIEW_ADMISSIONS->value); }
    public function view(User $user, Admission $admission): bool { return $user->hasPermissionTo(AdmissionPermissions::VIEW_ADMISSIONS->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(AdmissionPermissions::GRANT_ADMISSIONS->value); }
    public function delete(User $user, Admission $admission): bool { return $user->hasPermissionTo(AdmissionPermissions::DELETE_ADMISSIONS->value); }
}
