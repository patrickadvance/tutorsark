<?php

namespace App\Modules\School\FinanceManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum InvoiceItemPermissions: string implements ModelPermission
{
    case VIEW_INVOICE_ITEMS    = 'invoice-items.view';
    case DISCOUNT_INVOICE_ITEM = 'invoice-items.discount';
    case WAIVE_INVOICE_ITEM    = 'invoice-items.waive';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_INVOICE_ITEMS    => 'View invoice line items',
            self::DISCOUNT_INVOICE_ITEM => 'Apply discounts to invoice line items',
            self::WAIVE_INVOICE_ITEM    => 'Waive invoice line items',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::FINANCE_MANAGEMENT;
    }

    public function isDefault(): bool { return false; }
    public function isPlatform(): bool { return false; }
}
