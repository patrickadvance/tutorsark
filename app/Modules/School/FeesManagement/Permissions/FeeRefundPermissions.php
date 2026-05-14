<?php

namespace App\Modules\School\FeesManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FeeRefundPermissions: string implements ModelPermission
{
    case VIEW_FEE_REFUNDS = 'fee-refunds.view';
    case CREATE_FEE_REFUNDS = 'fee-refunds.create';
    case APPROVE_FEE_REFUNDS = 'fee-refunds.approve';
    case REJECT_FEE_REFUNDS = 'fee-refunds.reject';
    case PROCESS_FEE_REFUNDS = 'fee-refunds.process';
    case DELETE_FEE_REFUNDS = 'fee-refunds.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FEE_REFUNDS => 'View fee refund requests',
            self::CREATE_FEE_REFUNDS => 'Submit new fee refund requests',
            self::APPROVE_FEE_REFUNDS => 'Approve fee refund requests',
            self::REJECT_FEE_REFUNDS => 'Reject fee refund requests',
            self::PROCESS_FEE_REFUNDS => 'Process and disburse approved fee refunds',
            self::DELETE_FEE_REFUNDS => 'Delete fee refund records',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FEE_REFUNDS,
            self::CREATE_FEE_REFUNDS,
            self::APPROVE_FEE_REFUNDS,
            self::REJECT_FEE_REFUNDS,
            self::PROCESS_FEE_REFUNDS,
            self::DELETE_FEE_REFUNDS => ModuleEnum::FEES_MANAGEMENT,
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
