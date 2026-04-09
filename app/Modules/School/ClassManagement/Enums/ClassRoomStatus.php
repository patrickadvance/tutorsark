<?php

namespace App\Modules\School\ClassManagement\Enums;

enum ClassRoomStatus: string
{
    case ACTIVE      = 'active';
    case INACTIVE    = 'inactive';
    case MAINTENANCE = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE      => 'Active',
            self::INACTIVE    => 'Inactive',
            self::MAINTENANCE => 'Under Maintenance',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE      => 'success',
            self::INACTIVE    => 'secondary',
            self::MAINTENANCE => 'destructive',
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
