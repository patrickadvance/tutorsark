<?php

namespace App\Modules\School\SessionManagement\Enums;

enum TermStatus: string
{
    case DRAFT     = 'draft';
    case UPCOMING  = 'upcoming';
    case ACTIVE    = 'active';
    case COMPLETED = 'completed';

    /**
     * Human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::DRAFT     => 'Draft',
            self::UPCOMING  => 'Upcoming',
            self::ACTIVE    => 'Active',
            self::COMPLETED => 'Completed',
        };
    }

    /**
     * All string values — useful for validation Rule::in().
     *
     * @return string[]
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * All cases as [value => label] pairs — useful for frontend selects.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $case) => $carry + [$case->value => $case->label()],
            [],
        );
    }
}
