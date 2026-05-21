<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Modules\School\FeesManagement\Permissions\PaymentPermissions;

class PaymentPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(PaymentPermissions::VIEW_PAYMENTS->value); }
    public function view(User $user, Payment $payment): bool { return $user->hasPermissionTo(PaymentPermissions::VIEW_PAYMENTS->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(PaymentPermissions::CREATE_PAYMENTS->value); }
    public function update(User $user, Payment $payment): bool { return $user->hasPermissionTo(PaymentPermissions::EDIT_PAYMENTS->value); }
    public function delete(User $user, Payment $payment): bool { return $user->hasPermissionTo(PaymentPermissions::DELETE_PAYMENTS->value); }
    public function restore(User $user, Payment $payment): bool { return false; }
    public function forceDelete(User $user, Payment $payment): bool { return false; }
}
