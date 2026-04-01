<?php

namespace App\Modules\School\IdCardManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\IdCardManagement\Models\IdCard;

class IdCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ID_CARDS->value);
    }

    public function view(User $user, IdCard $idCard): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_ID_CARDS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::ISSUE_ID_CARDS->value);
    }

    public function update(User $user, IdCard $idCard): bool
    {
        return $user->hasPermissionTo(PermissionEnum::ISSUE_ID_CARDS->value);
    }

    public function revoke(User $user, IdCard $idCard): bool
    {
        return $user->hasPermissionTo(PermissionEnum::REVOKE_ID_CARDS->value);
    }
}
