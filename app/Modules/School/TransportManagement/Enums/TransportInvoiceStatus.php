<?php

namespace App\Modules\School\TransportManagement\Enums;

enum TransportInvoiceStatus: string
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
            self::PENDING   => 'secondary',
            self::PARTIAL   => 'outline',
            self::PAID      => 'success',
            self::CANCELLED => 'destructive',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'   => $s->value,
            'label'   => $s->label(),
            'variant' => $s->badgeVariant(),
        ])->all();
    }
}
