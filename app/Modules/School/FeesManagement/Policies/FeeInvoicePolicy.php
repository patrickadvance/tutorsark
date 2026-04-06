<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeInvoice;

class FeeInvoicePolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(PermissionEnum::VIEW_FINANCES->value); }
    public function view(User $user, FeeInvoice $feeInvoice): bool { return $user->hasPermissionTo(PermissionEnum::VIEW_FINANCES->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(PermissionEnum::MANAGE_PAYMENTS->value); }
    public function update(User $user, FeeInvoice $feeInvoice): bool { return $user->hasPermissionTo(PermissionEnum::MANAGE_PAYMENTS->value); }
    public function delete(User $user, FeeInvoice $feeInvoice): bool { return false; }
    public function restore(User $user, FeeInvoice $feeInvoice): bool { return false; }
    public function forceDelete(User $user, FeeInvoice $feeInvoice): bool { return false; }
}
