<?php

namespace App\Policies;

use App\Enums\MorphAlias;
use App\Modules\School\PaymentManagement\Permissions\BankAccountPermissions;
use App\Models\BankAccount;
use App\Models\User;

class BankAccountPolicy
{
    /** Any authenticated user can see their own accounts; school staff with VIEW_FINANCES can see school accounts. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, BankAccount $bankAccount): bool
    {
        return $this->ownsOrManages($user, $bankAccount);
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Only deactivation is allowed — no full update. */
    public function deactivate(User $user, BankAccount $bankAccount): bool
    {
        return $this->ownsOrManages($user, $bankAccount);
    }

    private function ownsOrManages(User $user, BankAccount $bankAccount): bool
    {
        // User owns this account
        if ($bankAccount->owner_type === MorphAlias::User->value && (int) $bankAccount->owner_id === $user->id) {
            return true;
        }

        // School-owned: require MANAGE_FEE_STRUCTURE permission
        if ($bankAccount->owner_type === MorphAlias::School->value) {
            return $user->hasPermissionTo(BankAccountPermissions::EDIT_BANK_ACCOUNTS->value);
        }

        return false;
    }
}

