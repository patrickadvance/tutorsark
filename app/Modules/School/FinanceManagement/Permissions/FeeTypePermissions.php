<?php

namespace App\Modules\School\FinanceManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FeeTypePermissions: string implements ModelPermission
{
    case VIEW_FEE_TYPES = 'fee-types.view';
    case CREATE_FEE_TYPES = 'fee-types.create';
    case EDIT_FEE_TYPES = 'fee-types.edit';
    case DELETE_FEE_TYPES = 'fee-types.delete';
    case RESTORE_FEE_TYPES = 'fee-types.restore';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FEE_TYPES => 'View fee types',
            self::CREATE_FEE_TYPES => 'Create new fee types',
            self::EDIT_FEE_TYPES => 'Edit existing fee types',
            self::DELETE_FEE_TYPES => 'Delete fee types',
            self::RESTORE_FEE_TYPES => 'Restore soft-deleted fee types',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FEE_TYPES,
            self::CREATE_FEE_TYPES,
            self::EDIT_FEE_TYPES,
            self::DELETE_FEE_TYPES,
            self::RESTORE_FEE_TYPES => ModuleEnum::FINANCE_MANAGEMENT,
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
