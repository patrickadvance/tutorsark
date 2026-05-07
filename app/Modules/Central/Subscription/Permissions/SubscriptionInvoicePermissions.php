<?php

namespace App\Modules\Central\Subscription\Permissions;

use App\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum SubscriptionInvoicePermissions: string implements ModulePermission
{
    case VIEW_SUBSCRIPTION_INVOICES   = 'subscription-invoices.view';
    case MANAGE_SUBSCRIPTION_INVOICES = 'subscription-invoices.manage';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SUBSCRIPTION_INVOICES   => 'View subscription invoices',
            self::MANAGE_SUBSCRIPTION_INVOICES => 'Mark invoices as paid and manage billing records',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::SUBSCRIPTION_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return true;
    }
}