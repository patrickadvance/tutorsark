<?php

namespace App\Modules\School\PaymentManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum PaymentPermissions: string implements ModelPermission
{
    case VIEW_PAYMENTS   = 'payments.view';
    case CREATE_PAYMENTS = 'payments.create';
    case EDIT_PAYMENTS   = 'payments.edit';
    case DELETE_PAYMENTS = 'payments.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_PAYMENTS   => 'View payments',
            self::CREATE_PAYMENTS => 'Record new payments',
            self::EDIT_PAYMENTS   => 'Confirm / edit payment records',
            self::DELETE_PAYMENTS => 'Delete payment records',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_PAYMENTS,
            self::CREATE_PAYMENTS,
            self::EDIT_PAYMENTS,
            self::DELETE_PAYMENTS => ModuleEnum::PAYMENT_MANAGEMENT,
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
