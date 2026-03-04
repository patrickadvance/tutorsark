<?php

namespace App\Modules\School\StaffManagement\Enums;

enum EmploymentType: string
{
    case FULL_TIME = 'full-time';
    case PART_TIME = 'part-time';
    case CONTRACT = 'contract';

    /**
     * Get the display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::FULL_TIME => 'Full-Time',
            self::PART_TIME => 'Part-Time',
            self::CONTRACT => 'Contract',
        };
    }

    /**
     * Get all values.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get types as options for forms.
     */
    public static function options(): array
    {
        return collect(self::cases())->map(fn ($t) => [
            'value' => $t->value,
            'label' => $t->label(),
        ])->all();
    }
}
