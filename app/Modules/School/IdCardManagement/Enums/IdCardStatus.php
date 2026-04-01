<?php

namespace App\Modules\School\IdCardManagement\Enums;

enum IdCardStatus: string
{
    case ACTIVE    = 'active';
    case INACTIVE  = 'inactive';
    case LOST      = 'lost';
    case EXPIRED   = 'expired';
    case SUSPENDED = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE    => 'Active',
            self::INACTIVE  => 'Inactive',
            self::LOST      => 'Lost',
            self::EXPIRED   => 'Expired',
            self::SUSPENDED => 'Suspended',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE    => 'default',
            self::INACTIVE  => 'secondary',
            self::LOST      => 'destructive',
            self::EXPIRED   => 'outline',
            self::SUSPENDED => 'destructive',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'       => $s->value,
            'label'       => $s->label(),
            'variant'     => $s->badgeVariant(),
            'destructive' => ! $s->isActive(),
        ])->all();
    }
}
