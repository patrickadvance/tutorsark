<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum BookCopyStatus: string
{
    case AVAILABLE  = 'available';
    case BORROWED   = 'borrowed';
    case RESERVED   = 'reserved';
    case DAMAGED    = 'damaged';
    case LOST       = 'lost';
    case WITHDRAWN  = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Available',
            self::BORROWED  => 'Borrowed',
            self::RESERVED  => 'Reserved',
            self::DAMAGED   => 'Damaged',
            self::LOST      => 'Lost',
            self::WITHDRAWN => 'Withdrawn',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::AVAILABLE => 'success',
            self::BORROWED  => 'warning',
            self::RESERVED  => 'outline',
            self::DAMAGED   => 'destructive',
            self::LOST      => 'destructive',
            self::WITHDRAWN => 'secondary',
        };
    }

    public function isAvailableForLoan(): bool
    {
        return $this === self::AVAILABLE;
    }

    public function isDestructive(): bool
    {
        return in_array($this, [self::DAMAGED, self::LOST, self::WITHDRAWN]);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $case) => [
            'value'       => $case->value,
            'label'       => $case->label(),
            'variant'     => $case->badgeVariant(),
            'destructive' => $case->isDestructive(),
        ])->all();
    }
}
