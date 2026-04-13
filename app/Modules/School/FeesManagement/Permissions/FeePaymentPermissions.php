<?php

namespace App\Modules\School\FeesManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum FeePaymentPermissions: string implements ModulePermission
{
    case VIEW_FEE_PAYMENTS = 'fee-payments.view';
    case CREATE_FEE_PAYMENTS = 'fee-payments.create';
    case EDIT_FEE_PAYMENTS = 'fee-payments.edit';
    case DELETE_FEE_PAYMENTS = 'fee-payments.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FEE_PAYMENTS => 'View fee payments',
            self::CREATE_FEE_PAYMENTS => 'Record new fee payments',
            self::EDIT_FEE_PAYMENTS => 'Edit existing fee payment records',
            self::DELETE_FEE_PAYMENTS => 'Delete fee payment records',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::FEES_MANAGEMENT;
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
