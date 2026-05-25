<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TransportInvoicePermissions: string implements ModelPermission
{
    case VIEW_TRANSPORT_INVOICES = 'transport-invoices.view';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TRANSPORT_INVOICES => 'View transport invoices',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::TRANSPORT_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return false;
    }
}
