<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case PENDING   = 'pending';
    case PAID      = 'paid';
    case OVERDUE   = 'overdue';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Pending',
            self::PAID      => 'Paid',
            self::OVERDUE   => 'Overdue',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING   => 'secondary',
            self::PAID      => 'success',
            self::OVERDUE   => 'destructive',
            self::CANCELLED => 'outline',
        };
    }
}
