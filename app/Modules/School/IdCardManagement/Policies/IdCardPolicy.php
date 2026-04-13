<?php

namespace App\Modules\School\IdCardManagement\Policies;

use App\Modules\School\IdCardManagement\Permissions\IdCardPermissions;
use App\Models\User;
use App\Modules\School\IdCardManagement\Models\IdCard;

class IdCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(IdCardPermissions::VIEW_ID_CARDS->value);
    }

    public function view(User $user, IdCard $idCard): bool
    {
        return $user->hasPermissionTo(IdCardPermissions::VIEW_ID_CARDS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(IdCardPermissions::ISSUE_ID_CARDS->value);
    }

    public function update(User $user, IdCard $idCard): bool
    {
        return $user->hasPermissionTo(IdCardPermissions::ISSUE_ID_CARDS->value);
    }

    public function revoke(User $user, IdCard $idCard): bool
    {
        return $user->hasPermissionTo(IdCardPermissions::REVOKE_ID_CARDS->value);
    }
}
