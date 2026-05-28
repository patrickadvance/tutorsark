<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum LoanStatus: string
{
    case ISSUED   = 'issued';
    case RETURNED = 'returned';
    case OVERDUE  = 'overdue';
    case LOST     = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::ISSUED   => 'Issued',
            self::RETURNED => 'Returned',
            self::OVERDUE  => 'Overdue',
            self::LOST     => 'Lost',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ISSUED   => 'outline',
            self::RETURNED => 'success',
            self::OVERDUE  => 'destructive',
            self::LOST     => 'secondary',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::ISSUED, self::OVERDUE]);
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
