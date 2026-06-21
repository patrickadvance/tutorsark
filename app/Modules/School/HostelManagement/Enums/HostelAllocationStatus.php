<?php

namespace App\Modules\School\HostelManagement\Enums;

enum HostelAllocationStatus: string
{
    case ACTIVE = 'active';
    case CHECKED_OUT = 'checked_out';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::CHECKED_OUT => 'Checked Out',
            self::CANCELLED => 'Cancelled',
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
            self::CHECKED_OUT => 'secondary',
            self::CANCELLED => 'destructive',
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
