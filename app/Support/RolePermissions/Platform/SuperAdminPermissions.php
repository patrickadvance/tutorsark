<?php

namespace App\Support\RolePermissions\Platform;

use App\Contracts\RolePermissionSet;
use App\Permissions\DeveloperAccessApplicationPermissions;
use App\Permissions\PlanPermissions;
use App\Permissions\SubscriptionInvoicePermissions;
use App\Permissions\SubscriptionPermissions;
use App\Modules\Universal\SupportManagement\Permissions\TicketCategoryPermissions;
use App\Permissions\DomainPermissions;
use App\Permissions\ModulePermissions;
use App\Permissions\ReviewPermissions;
use App\Permissions\SchoolPermissions;

class SuperAdminPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Schools
            SchoolPermissions::VIEW_SCHOOLS,
            SchoolPermissions::CREATE_SCHOOLS,
            SchoolPermissions::EDIT_SCHOOLS,
            SchoolPermissions::DELETE_SCHOOLS,
            SchoolPermissions::MANAGE_SCHOOL_SETTINGS,
            // Domains
            DomainPermissions::VIEW_DOMAINS,
            DomainPermissions::CREATE_DOMAINS,
            DomainPermissions::EDIT_DOMAINS,
            DomainPermissions::DELETE_DOMAINS,
            // Modules
            ModulePermissions::VIEW_MODULES,
            ModulePermissions::CREATE_MODULES,
            ModulePermissions::EDIT_MODULES,
            ModulePermissions::DELETE_MODULES,
            ModulePermissions::TOGGLE_MODULES,
            // Reviews
            ReviewPermissions::VIEW_REVIEWS,
            ReviewPermissions::CREATE_REVIEWS,
            ReviewPermissions::EDIT_REVIEWS,
            ReviewPermissions::DELETE_REVIEWS,
            // Developer access
            DeveloperAccessApplicationPermissions::MANAGE_DEVELOPER_ACCESS,
            DeveloperAccessApplicationPermissions::GRANT_DEVELOPER_ACCESS,
            DeveloperAccessApplicationPermissions::REVOKE_DEVELOPER_ACCESS,
            // Plans
            PlanPermissions::VIEW_PLANS,
            PlanPermissions::CREATE_PLANS,
            PlanPermissions::EDIT_PLANS,
            PlanPermissions::DELETE_PLANS,
            // Subscriptions
            SubscriptionPermissions::VIEW_SUBSCRIPTIONS,
            SubscriptionPermissions::CREATE_SUBSCRIPTIONS,
            SubscriptionPermissions::EDIT_SUBSCRIPTIONS,
            SubscriptionPermissions::DELETE_SUBSCRIPTIONS,
            // Subscription invoices
            SubscriptionInvoicePermissions::VIEW_SUBSCRIPTION_INVOICES,
            SubscriptionInvoicePermissions::MANAGE_SUBSCRIPTION_INVOICES,
            // Ticket categories
            TicketCategoryPermissions::VIEW_TICKET_CATEGORIES,
            TicketCategoryPermissions::CREATE_TICKET_CATEGORIES,
            TicketCategoryPermissions::EDIT_TICKET_CATEGORIES,
            TicketCategoryPermissions::DELETE_TICKET_CATEGORIES,
        ];
    }
}
