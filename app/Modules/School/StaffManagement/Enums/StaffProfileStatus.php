<?php

namespace App\Modules\School\StaffManagement\Enums;

enum StaffProfileStatus: string
{
    case ACTIVE = 'active';
    case ON_LEAVE = 'on-leave';
    case SUSPENDED = 'suspended';
    case TERMINATED = 'terminated';
    case RESIGNED = 'resigned';

    /**
     * Get the display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::ON_LEAVE => 'On Leave',
            self::SUSPENDED => 'Suspended',
            self::TERMINATED => 'Terminated',
            self::RESIGNED => 'Resigned',
        };
    }

    /**
     * Get badge variant for the UI.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE => 'default',
            self::ON_LEAVE => 'secondary',
            self::SUSPENDED => 'destructive',
            self::TERMINATED => 'outline',
            self::RESIGNED => 'outline',
        };
    }

    /**
     * Whether this status counts as "active".
     */
    public function isActive(): bool
    {
        return ! in_array($this, [self::TERMINATED, self::RESIGNED, self::SUSPENDED]);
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