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

    public function color(): string
    {
        return match ($this) {
            self::PENDING   => 'yellow',
            self::PAID      => 'green',
            self::OVERDUE   => 'red',
            self::CANCELLED => 'gray',
        };
    }
}
