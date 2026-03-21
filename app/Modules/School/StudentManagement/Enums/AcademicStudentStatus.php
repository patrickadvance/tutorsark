<?php

namespace App\Modules\School\StudentManagement\Enums;

enum AcademicStudentStatus: string
{
    case ENROLLED   = 'enrolled';
    case WITHDRAWN  = 'withdrawn';
    case TRANSFERRED = 'transferred';
    case PROMOTED   = 'promoted';
    case GRADUATED  = 'graduated';

    public function label(): string
    {
        return match ($this) {
            self::ENROLLED    => 'Enrolled',
            self::WITHDRAWN   => 'Withdrawn',
            self::TRANSFERRED => 'Transferred',
            self::PROMOTED    => 'Promoted',
            self::GRADUATED   => 'Graduated',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ENROLLED    => 'default',
            self::WITHDRAWN   => 'destructive',
            self::TRANSFERRED => 'secondary',
            self::PROMOTED    => 'outline',
            self::GRADUATED   => 'outline',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ENROLLED;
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
