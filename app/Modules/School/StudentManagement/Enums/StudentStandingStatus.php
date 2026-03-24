<?php

namespace App\Modules\School\StudentManagement\Enums;

enum StudentStandingStatus: string
{
    case ACTIVE      = 'active';
    case ON_LEAVE    = 'on-leave';
    case SUSPENDED   = 'suspended';
    case EXPELLED    = 'expelled';
    case GRADUATED   = 'graduated';
    case TRANSFERRED = 'transferred';
    case WITHDRAWN   = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE      => 'Active',
            self::ON_LEAVE    => 'On Leave',
            self::SUSPENDED   => 'Suspended',
            self::EXPELLED    => 'Expelled',
            self::GRADUATED   => 'Graduated',
            self::TRANSFERRED => 'Transferred',
            self::WITHDRAWN   => 'Withdrawn',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ACTIVE      => 'default',
            self::ON_LEAVE    => 'secondary',
            self::SUSPENDED   => 'destructive',
            self::EXPELLED    => 'destructive',
            self::GRADUATED   => 'outline',
            self::TRANSFERRED => 'outline',
            self::WITHDRAWN   => 'outline',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::ACTIVE, self::ON_LEAVE]);
    }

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
