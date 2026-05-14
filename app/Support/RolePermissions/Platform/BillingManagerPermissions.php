<?php

namespace App\Support\RolePermissions\Platform;

use App\Contracts\RolePermissionSet;
use App\Permissions\PlanPermissions;
use App\Permissions\SubscriptionInvoicePermissions;
use App\Permissions\SubscriptionPermissions;
use App\Permissions\SchoolPermissions;

class BillingManagerPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Schools (view only)
            SchoolPermissions::VIEW_SCHOOLS,
            // Plans (full)
            PlanPermissions::VIEW_PLANS,
            PlanPermissions::CREATE_PLANS,
            PlanPermissions::EDIT_PLANS,
            PlanPermissions::DELETE_PLANS,
            // Subscriptions (full)
            SubscriptionPermissions::VIEW_SUBSCRIPTIONS,
            SubscriptionPermissions::CREATE_SUBSCRIPTIONS,
            SubscriptionPermissions::EDIT_SUBSCRIPTIONS,
            SubscriptionPermissions::DELETE_SUBSCRIPTIONS,
            // Subscription invoices (full)
            SubscriptionInvoicePermissions::VIEW_SUBSCRIPTION_INVOICES,
            SubscriptionInvoicePermissions::MANAGE_SUBSCRIPTION_INVOICES,
        ];
    }
}
