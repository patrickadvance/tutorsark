<?php

namespace App\Enums;

enum ScopedRoleStatus: string
{
    case ACTIVE = 'active';
    case REVOKED = 'revoked';
    case SUSPENDED = 'suspended';

    /**
     * Get the display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::REVOKED => 'Revoked',
            self::SUSPENDED => 'Suspended',
        };
    }

    /**
     * Get badge variant for the UI.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE => 'default',
            self::REVOKED => 'outline',
            self::SUSPENDED => 'destructive',
        };
    }

    /**
     * Whether this status counts as "active".
     */
    public function isActive(): bool
    {
        return ! in_array($this, [self::REVOKED, self::SUSPENDED]);
    }

    /**
     * Get all status values.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get statuses as options for forms.
     */
    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value' => $s->value,
            'label' => $s->label(),
            'variant' => $s->badgeVariant(),
            'destructive' => ! $s->isActive(),
        ])->all();
    }
}
