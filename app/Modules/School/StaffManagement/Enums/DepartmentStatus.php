<?php

namespace App\Modules\School\StaffManagement\Enums;

enum DepartmentStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case ARCHIVED = 'archived';

    /**
     * Get the display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::ARCHIVED => 'Archived',
        };
    }

    /**
     * Get badge variant for the UI.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE => 'default',
            self::INACTIVE => 'secondary',
            self::ARCHIVED => 'outline',
        };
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
        ])->all();
    }
}
