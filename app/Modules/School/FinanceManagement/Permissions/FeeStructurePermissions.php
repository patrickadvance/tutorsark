<?php

namespace App\Modules\School\FinanceManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FeeStructurePermissions: string implements ModelPermission
{
    case VIEW_FEE_STRUCTURES = 'fee-structures.view';
    case CREATE_FEE_STRUCTURES = 'fee-structures.create';
    case EDIT_FEE_STRUCTURES = 'fee-structures.edit';
    case DELETE_FEE_STRUCTURES = 'fee-structures.delete';
    case RESTORE_FEE_STRUCTURES = 'fee-structures.restore';
    case MANAGE_FEE_STRUCTURE = 'fee-structures.manage';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FEE_STRUCTURES => 'View fee structures',
            self::CREATE_FEE_STRUCTURES => 'Create new fee structures',
            self::EDIT_FEE_STRUCTURES => 'Edit existing fee structures',
            self::DELETE_FEE_STRUCTURES => 'Delete fee structures',
            self::RESTORE_FEE_STRUCTURES => 'Restore soft-deleted fee structures',
            self::MANAGE_FEE_STRUCTURE => 'Manage school fee structure and bank accounts',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FEE_STRUCTURES,
            self::CREATE_FEE_STRUCTURES,
            self::EDIT_FEE_STRUCTURES,
            self::DELETE_FEE_STRUCTURES,
            self::RESTORE_FEE_STRUCTURES,
            self::MANAGE_FEE_STRUCTURE => ModuleEnum::FINANCE_MANAGEMENT,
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
