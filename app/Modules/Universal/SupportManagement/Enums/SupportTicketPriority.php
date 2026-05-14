<?php

namespace App\Modules\Universal\SupportManagement\Enums;

enum SupportTicketPriority: string
{
    case LOW    = 'low';
    case MEDIUM = 'medium';
    case HIGH   = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::LOW    => 'Low',
            self::MEDIUM => 'Medium',
            self::HIGH   => 'High',
            self::URGENT => 'Urgent',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::LOW    => 'secondary',
            self::MEDIUM => 'outline',
            self::HIGH   => 'warning',
            self::URGENT => 'destructive',
        };
    }

    /**
     * SLA response time in hours.
     */
    public function slaHours(): int
    {
        return match ($this) {
            self::LOW    => 72,
            self::MEDIUM => 24,
            self::HIGH   => 8,
            self::URGENT => 4,
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($p) => [
            'value'   => $p->value,
            'label'   => $p->label(),
            'variant' => $p->badgeVariant(),
            'sla'     => $p->slaHours(),
        ])->all();
    }
}
