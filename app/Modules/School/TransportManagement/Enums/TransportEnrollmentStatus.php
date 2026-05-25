<?php

namespace App\Modules\School\TransportManagement\Enums;

enum TransportEnrollmentStatus: string
{
    case PENDING   = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Pending',
            self::CONFIRMED => 'Confirmed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING   => 'secondary',
            self::CONFIRMED => 'success',
            self::CANCELLED => 'destructive',
        };
    }

    public function isActive(): bool
    {
        return $this === self::CONFIRMED;
    }

    /** Whether this status is considered destructive in the UI. */
    public function isDestructive(): bool
    {
        return $this === self::CANCELLED;
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'       => $s->value,
            'label'       => $s->label(),
            'variant'     => $s->badgeVariant(),
            'destructive' => $s->isDestructive(),
        ])->all();
    }
}
