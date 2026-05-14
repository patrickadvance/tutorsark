<?php

namespace App\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum SubscriptionInvoicePermissions: string implements ModelPermission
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

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_SUBSCRIPTION_INVOICES,
            self::MANAGE_SUBSCRIPTION_INVOICES => null,
        };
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
