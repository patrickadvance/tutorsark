<?php

namespace App\Modules\School\FinanceManagement\Enums;

enum PaymentStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Confirmed  = 'confirmed';
    case Failed     = 'failed';
    case Expired    = 'expired';
    case Cancelled  = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending    => 'Pending',
            self::Processing => 'Processing',
            self::Confirmed  => 'Confirmed',
            self::Failed     => 'Failed',
            self::Expired    => 'Expired',
            self::Cancelled  => 'Cancelled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Confirmed  => 'default',
            self::Pending    => 'secondary',
            self::Processing => 'outline',
            self::Failed,
            self::Expired,
            self::Cancelled  => 'destructive',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value' => $s->value,
            'label' => $s->label(),
        ])->all();
    }
}
