<?php

namespace App\Modules\School\AdmissionManagement\Enums;

enum AdmissionStatus: string
{
    case OFFERED  = 'offered';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
    case EXPIRED  = 'expired';

    public function label(): string
    {
        return match($this) {
            self::OFFERED  => 'Offered',
            self::ACCEPTED => 'Accepted',
            self::REJECTED => 'Declined',
            self::EXPIRED  => 'Expired',
        };
    }

    public function badgeVariant(): string
    {
        return match($this) {
            self::OFFERED  => 'secondary',
            self::ACCEPTED => 'default',
            self::REJECTED => 'destructive',
            self::EXPIRED  => 'outline',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'   => $s->value,
            'label'   => $s->label(),
            'variant' => $s->badgeVariant(),
        ])->toArray();
    }
}
