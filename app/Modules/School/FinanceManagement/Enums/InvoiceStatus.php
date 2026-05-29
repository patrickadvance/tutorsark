<?php

namespace App\Modules\School\FinanceManagement\Enums;

enum InvoiceStatus: string
{
    case PENDING   = 'pending';
    case PARTIAL   = 'partial';
    case PAID      = 'paid';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Pending',
            self::PARTIAL   => 'Partial',
            self::PAID      => 'Paid',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING   => 'warning',
            self::PARTIAL   => 'info',
            self::PAID      => 'success',
            self::CANCELLED => 'destructive',
        };
    }

    /** Return [['value' => ..., 'label' => ...], ...] for select inputs. */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
