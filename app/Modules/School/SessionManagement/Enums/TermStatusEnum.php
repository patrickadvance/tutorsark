<?php

namespace App\Modules\School\SessionManagement\Enums;

enum TermStatusEnum: string
{
    case UPCOMING  = 'upcoming';
    case ONGOING   = 'ongoing';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    /**
     * Human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::UPCOMING  => 'Upcoming',
            self::ONGOING   => 'Ongoing',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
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
