<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum BookCondition: string
{
    case GOOD = 'good';
    case FAIR = 'fair';
    case DAMAGED = 'damaged';
    case LOST = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::GOOD    => 'Good',
            self::FAIR    => 'Fair',
            self::DAMAGED => 'Damaged',
            self::LOST    => 'Lost',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::GOOD    => 'success',
            self::FAIR    => 'warning',
            self::DAMAGED => 'destructive',
            self::LOST    => 'secondary',
        };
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
