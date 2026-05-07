<?php

namespace App\Modules\Central\Subscription\Policies;

use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Modules\Central\Subscription\Permissions\SubscriptionInvoicePermissions;

class SubscriptionInvoicePolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(SubscriptionInvoicePermissions::VIEW_SUBSCRIPTION_INVOICES->value); }
    public function view(User $user, SubscriptionInvoice $invoice): bool { return $user->hasPermissionTo(SubscriptionInvoicePermissions::VIEW_SUBSCRIPTION_INVOICES->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(SubscriptionInvoicePermissions::MANAGE_SUBSCRIPTION_INVOICES->value); }
    public function update(User $user, SubscriptionInvoice $invoice): bool { return $user->hasPermissionTo(SubscriptionInvoicePermissions::MANAGE_SUBSCRIPTION_INVOICES->value); }
    public function delete(User $user, SubscriptionInvoice $invoice): bool { return false; }
    public function restore(User $user, SubscriptionInvoice $invoice): bool { return false; }
    public function forceDelete(User $user, SubscriptionInvoice $invoice): bool { return false; }
}