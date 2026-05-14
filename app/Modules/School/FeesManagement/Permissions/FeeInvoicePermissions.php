<?php

namespace App\Modules\School\FeesManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FeeInvoicePermissions: string implements ModelPermission
{
    case VIEW_FEE_INVOICES = 'fee-invoices.view';
    case CREATE_FEE_INVOICES = 'fee-invoices.create';
    case EDIT_FEE_INVOICES = 'fee-invoices.edit';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FEE_INVOICES => 'View fee invoices',
            self::CREATE_FEE_INVOICES => 'Create new fee invoices',
            self::EDIT_FEE_INVOICES => 'Edit existing fee invoices',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FEE_INVOICES,
            self::CREATE_FEE_INVOICES,
            self::EDIT_FEE_INVOICES => ModuleEnum::FEES_MANAGEMENT,
        };
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
