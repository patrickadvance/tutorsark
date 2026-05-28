<?php

namespace App\Modules\School\TransportManagement\Enums;

enum MaintenanceStatus: string
{
    case SCHEDULED   = 'scheduled';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED   = 'completed';
    case CANCELLED   = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::SCHEDULED   => 'Scheduled',
            self::IN_PROGRESS => 'In Progress',
            self::COMPLETED   => 'Completed',
            self::CANCELLED   => 'Cancelled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::SCHEDULED   => 'secondary',
            self::IN_PROGRESS => 'info',
            self::COMPLETED   => 'success',
            self::CANCELLED   => 'destructive',
        };
    }

    public function isDestructive(): bool
    {
        return $this === self::CANCELLED;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $s) => [
            'value'       => $s->value,
            'label'       => $s->label(),
            'variant'     => $s->badgeVariant(),
            'destructive' => $s->isDestructive(),
        ])->all();
    }
}
