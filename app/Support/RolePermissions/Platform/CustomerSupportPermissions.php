<?php

namespace App\Support\RolePermissions\Platform;

use App\Contracts\RolePermissionSet;
use App\Permissions\PlanPermissions;
use App\Permissions\SubscriptionInvoicePermissions;
use App\Permissions\SubscriptionPermissions;
use App\Modules\Universal\SupportManagement\Permissions\TicketCategoryPermissions;
use App\Permissions\SchoolPermissions;

class CustomerSupportPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Schools (view only)
            SchoolPermissions::VIEW_SCHOOLS,
            // Plans & subscriptions (view only)
            PlanPermissions::VIEW_PLANS,
            SubscriptionPermissions::VIEW_SUBSCRIPTIONS,
            SubscriptionInvoicePermissions::VIEW_SUBSCRIPTION_INVOICES,
            // Ticket categories (view only)
            TicketCategoryPermissions::VIEW_TICKET_CATEGORIES,
        ];
    }
}
