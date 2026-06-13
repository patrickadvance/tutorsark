<?php

namespace App\Modules\School\StaffManagement\Enums;

enum RoleAssignmentStatus: string
{
    case ACTIVE = 'active';
    case REVOKED = 'revoked';
    case EXPIRED = 'expired';

    /**
     * Get the display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::REVOKED => 'Revoked',
            self::EXPIRED => 'Expired',
        };
    }

    /**
     * Get badge variant for the UI.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::REVOKED => 'destructive',
            self::EXPIRED => 'outline',
        };
    }

    /**
     * Whether this status counts as "active".
     */
    public function isActive(): bool
    {
        return $this === self::ACTIVE;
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
        ])->all();
    }
}
