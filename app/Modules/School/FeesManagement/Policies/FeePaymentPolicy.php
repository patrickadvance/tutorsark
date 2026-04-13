<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Modules\School\FeesManagement\Permissions\FeePaymentPermissions;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeePayment;

class FeePaymentPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(FeePaymentPermissions::VIEW_FEE_PAYMENTS->value); }
    public function view(User $user, FeePayment $feePayment): bool { return $user->hasPermissionTo(FeePaymentPermissions::VIEW_FEE_PAYMENTS->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(FeePaymentPermissions::CREATE_FEE_PAYMENTS->value); }
    public function update(User $user, FeePayment $feePayment): bool { return $user->hasPermissionTo(FeePaymentPermissions::EDIT_FEE_PAYMENTS->value); }
    public function delete(User $user, FeePayment $feePayment): bool { return $user->hasPermissionTo(FeePaymentPermissions::DELETE_FEE_PAYMENTS->value); }
    public function restore(User $user, FeePayment $feePayment): bool { return false; }
    public function forceDelete(User $user, FeePayment $feePayment): bool { return false; }
}
