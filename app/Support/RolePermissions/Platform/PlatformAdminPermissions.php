<?php

namespace App\Support\RolePermissions\Platform;

use App\Contracts\RolePermissionSet;
use App\Permissions\PlanPermissions;
use App\Permissions\SubscriptionInvoicePermissions;
use App\Permissions\SubscriptionPermissions;
use App\Modules\Universal\SupportManagement\Permissions\TicketCategoryPermissions;
use App\Permissions\DomainPermissions;
use App\Permissions\ModulePermissions;
use App\Permissions\SchoolPermissions;

class PlatformAdminPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Schools (no delete)
            SchoolPermissions::VIEW_SCHOOLS,
            SchoolPermissions::CREATE_SCHOOLS,
            SchoolPermissions::EDIT_SCHOOLS,
            SchoolPermissions::MANAGE_SCHOOL_SETTINGS,
            // Domains (no delete)
            DomainPermissions::VIEW_DOMAINS,
            DomainPermissions::CREATE_DOMAINS,
            DomainPermissions::EDIT_DOMAINS,
            // Modules (view + toggle only)
            ModulePermissions::VIEW_MODULES,
            ModulePermissions::TOGGLE_MODULES,
            // Plans (no delete)
            PlanPermissions::VIEW_PLANS,
            PlanPermissions::CREATE_PLANS,
            PlanPermissions::EDIT_PLANS,
            // Subscriptions (no delete)
            SubscriptionPermissions::VIEW_SUBSCRIPTIONS,
            SubscriptionPermissions::CREATE_SUBSCRIPTIONS,
            SubscriptionPermissions::EDIT_SUBSCRIPTIONS,
            // Subscription invoices
            SubscriptionInvoicePermissions::VIEW_SUBSCRIPTION_INVOICES,
            SubscriptionInvoicePermissions::MANAGE_SUBSCRIPTION_INVOICES,
            // Ticket categories (no delete)
            TicketCategoryPermissions::VIEW_TICKET_CATEGORIES,
            TicketCategoryPermissions::CREATE_TICKET_CATEGORIES,
            TicketCategoryPermissions::EDIT_TICKET_CATEGORIES,
        ];
    }
}
