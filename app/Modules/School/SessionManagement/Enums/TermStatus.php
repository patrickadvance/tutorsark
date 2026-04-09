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

    public function badgeVariant(): string
    {
        return match ($this) {
            self::DRAFT     => 'outline',
            self::UPCOMING  => 'info',
            self::ACTIVE    => 'success',
            self::COMPLETED => 'secondary',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'       => $s->value,
            'label'       => $s->label(),
            'variant'     => $s->badgeVariant(),
            'destructive' => ! $s->isActive(),
        ])->all();
    }
}
