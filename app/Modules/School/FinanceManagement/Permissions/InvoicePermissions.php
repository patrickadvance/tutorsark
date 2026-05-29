<?php

namespace App\Modules\School\FinanceManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum InvoicePermissions: string implements ModelPermission
{
    case VIEW_INVOICES   = 'invoices.view';
    case CREATE_INVOICES = 'invoices.create';
    case EDIT_INVOICES   = 'invoices.edit';
    case CANCEL_INVOICES = 'invoices.cancel';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_INVOICES   => 'View invoices',
            self::CREATE_INVOICES => 'Create new invoices',
            self::EDIT_INVOICES   => 'Edit existing invoices',
            self::CANCEL_INVOICES => 'Cancel invoices',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::FINANCE_MANAGEMENT;
    }

    public function isDefault(): bool { return false; }
    public function isPlatform(): bool { return false; }
}
