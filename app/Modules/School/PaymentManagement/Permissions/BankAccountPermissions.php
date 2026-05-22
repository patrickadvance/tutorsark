<?php

namespace App\Modules\School\PaymentManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum BankAccountPermissions: string implements ModelPermission
{
    case VIEW_BANK_ACCOUNTS       = 'bank-accounts.view';
    case CREATE_BANK_ACCOUNTS     = 'bank-accounts.create';
    case EDIT_BANK_ACCOUNTS       = 'bank-accounts.edit';
    case DEACTIVATE_BANK_ACCOUNTS = 'bank-accounts.deactivate';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_BANK_ACCOUNTS       => 'View bank accounts',
            self::CREATE_BANK_ACCOUNTS     => 'Create bank accounts',
            self::EDIT_BANK_ACCOUNTS       => 'Edit bank accounts',
            self::DEACTIVATE_BANK_ACCOUNTS => 'Deactivate bank accounts',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_BANK_ACCOUNTS,
            self::CREATE_BANK_ACCOUNTS,
            self::EDIT_BANK_ACCOUNTS,
            self::DEACTIVATE_BANK_ACCOUNTS => ModuleEnum::PAYMENT_MANAGEMENT,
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
