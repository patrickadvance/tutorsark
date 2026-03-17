<?php

namespace App\Enums;

enum DeveloperAccessApplicationStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    /**
     * Get the display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::PENDING  => 'Pending',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
        };
    }

    /**
     * Get badge variant for the UI.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING  => 'secondary',
            self::APPROVED => 'default',
            self::REJECTED => 'destructive',
        };
    }

    /**
     * Whether this status counts as "active" (used by HasStatusTracking to sync is_active).
     */
    public function isActive(): bool
    {
        return $this === self::APPROVED;
    }

    /**
     * Get all statuses as options for forms/filters.
     */
    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'   => $s->value,
            'label'   => $s->label(),
            'variant' => $s->badgeVariant(),
        ])->all();
    }
}
