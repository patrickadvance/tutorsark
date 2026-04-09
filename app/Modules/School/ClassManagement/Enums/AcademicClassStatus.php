<?php

namespace App\Modules\School\ClassManagement\Enums;

enum AcademicClassStatus: string
{
    case DRAFT     = 'draft';
    case ACTIVE    = 'active';
    case ARCHIVED  = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT    => 'Draft',
            self::ACTIVE   => 'Active',
            self::ARCHIVED => 'Archived',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::DRAFT    => 'outline',
            self::ACTIVE   => 'success',
            self::ARCHIVED => 'secondary',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * @return string[]
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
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
