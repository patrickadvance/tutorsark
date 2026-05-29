<?php

namespace App\Modules\School\FinanceManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum InvoiceRefundPermissions: string implements ModelPermission
{
    case VIEW_INVOICE_REFUNDS    = 'invoice-refunds.view';
    case CREATE_INVOICE_REFUNDS  = 'invoice-refunds.create';
    case APPROVE_INVOICE_REFUNDS = 'invoice-refunds.approve';
    case REJECT_INVOICE_REFUNDS  = 'invoice-refunds.reject';
    case PROCESS_INVOICE_REFUNDS = 'invoice-refunds.process';
    case DELETE_INVOICE_REFUNDS  = 'invoice-refunds.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_INVOICE_REFUNDS    => 'View invoice refund requests',
            self::CREATE_INVOICE_REFUNDS  => 'Submit new invoice refund requests',
            self::APPROVE_INVOICE_REFUNDS => 'Approve invoice refund requests',
            self::REJECT_INVOICE_REFUNDS  => 'Reject invoice refund requests',
            self::PROCESS_INVOICE_REFUNDS => 'Process and disburse approved invoice refunds',
            self::DELETE_INVOICE_REFUNDS  => 'Delete invoice refund records',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::FINANCE_MANAGEMENT;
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
