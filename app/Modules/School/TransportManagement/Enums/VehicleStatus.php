<?php

namespace App\Modules\School\TransportManagement\Enums;

enum VehicleStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case MAINTENANCE = 'maintenance';
    case OUT_OF_SERVICE = 'out_of_service';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::MAINTENANCE => 'Maintenance',
            self::OUT_OF_SERVICE => 'Out Of Service',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::INACTIVE => 'secondary',
            self::MAINTENANCE => 'warning',
            self::OUT_OF_SERVICE => 'destructive',
        };
    }

    public function isDestructive(): bool
    {
        return $this !== self::ACTIVE;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $status) => [
            'value' => $status->value,
            'label' => $status->label(),
            'variant' => $status->badgeVariant(),
            'destructive' => $status->isDestructive(),
        ])->all();
    }
}
