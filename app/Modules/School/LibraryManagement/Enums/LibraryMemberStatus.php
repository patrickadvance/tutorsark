<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum LibraryMemberStatus: string
{
    case ACTIVE    = 'active';
    case SUSPENDED = 'suspended';
    case EXPIRED   = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE    => 'Active',
            self::SUSPENDED => 'Suspended',
            self::EXPIRED   => 'Expired',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE    => 'success',
            self::SUSPENDED => 'destructive',
            self::EXPIRED   => 'secondary',
        };
    }

    public function canBorrow(): bool
    {
        return $this === self::ACTIVE;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $case) => [
            'value'   => $case->value,
            'label'   => $case->label(),
            'variant' => $case->badgeVariant(),
        ])->all();
    }
}
