<?php

namespace App\Modules\School\PaymentManagement\Enums;

enum RefundStatus: string
{
    case PENDING   = 'pending';
    case APPROVED  = 'approved';
    case REJECTED  = 'rejected';
    case PROCESSED = 'processed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Pending',
            self::APPROVED  => 'Approved',
            self::REJECTED  => 'Rejected',
            self::PROCESSED => 'Processed',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING   => 'secondary',
            self::APPROVED  => 'outline',
            self::REJECTED  => 'destructive',
            self::PROCESSED => 'default',
        };
    }
}
