<?php

namespace App\Modules\School\HostelManagement\Enums;

enum HostelRoomStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case UNDER_MAINTENANCE = 'under_maintenance';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::UNDER_MAINTENANCE => 'Under Maintenance',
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
            self::UNDER_MAINTENANCE => 'warning',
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
