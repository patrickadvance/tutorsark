<?php

namespace App\Modules\School\FinanceManagement\Policies;

use App\Models\User;
use App\Modules\School\FinanceManagement\Models\FeeType;
use App\Modules\School\FinanceManagement\Permissions\FeeTypePermissions;

class FeeTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(FeeTypePermissions::VIEW_FEE_TYPES->value);
    }

    public function view(User $user, FeeType $feeType): bool
    {
        return $user->hasPermissionTo(FeeTypePermissions::VIEW_FEE_TYPES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(FeeTypePermissions::CREATE_FEE_TYPES->value);
    }

    public function update(User $user, FeeType $feeType): bool
    {
        return ! $feeType->isSystem()
            && $user->hasPermissionTo(FeeTypePermissions::EDIT_FEE_TYPES->value);
    }

    public function delete(User $user, FeeType $feeType): bool
    {
        return ! $feeType->isSystem()
            && $user->hasPermissionTo(FeeTypePermissions::DELETE_FEE_TYPES->value);
    }

    public function restore(User $user, FeeType $feeType): bool
    {
        return ! $feeType->isSystem()
            && $user->hasPermissionTo(FeeTypePermissions::RESTORE_FEE_TYPES->value);
    }

    public function forceDelete(User $user, FeeType $feeType): bool
    {
        return false;
    }
}
