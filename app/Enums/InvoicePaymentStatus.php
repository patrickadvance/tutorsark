<?php

namespace App\Enums;

enum InvoicePaymentStatus: string
{
    case PENDING  = 'pending';
    case SUCCESS  = 'success';
    case FAILED   = 'failed';
    case REFUNDED = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::PENDING  => 'Pending',
            self::SUCCESS  => 'Success',
            self::FAILED   => 'Failed',
            self::REFUNDED => 'Refunded',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING  => 'warning',
            self::SUCCESS  => 'success',
            self::FAILED   => 'destructive',
            self::REFUNDED => 'info',
        };
    }
}
