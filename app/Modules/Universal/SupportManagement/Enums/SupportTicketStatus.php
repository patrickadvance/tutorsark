<?php

namespace App\Modules\Universal\SupportManagement\Enums;

enum SupportTicketStatus: string
{
    case OPEN               = 'open';
    case ASSIGNED           = 'assigned';
    case IN_PROGRESS        = 'in_progress';
    case PENDING_CUSTOMER = 'pending_customer';
    case RESOLVED           = 'resolved';
    case CLOSED             = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN                => 'Open',
            self::ASSIGNED            => 'Assigned',
            self::IN_PROGRESS         => 'In Progress',
            self::PENDING_CUSTOMER => 'Pending Customer',
            self::RESOLVED            => 'Resolved',
            self::CLOSED              => 'Closed',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::OPEN                => 'warning',
            self::ASSIGNED            => 'info',
            self::IN_PROGRESS         => 'info',
            self::PENDING_CUSTOMER => 'secondary',
            self::RESOLVED            => 'success',
            self::CLOSED              => 'outline',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::OPEN, self::ASSIGNED, self::IN_PROGRESS, self::PENDING_CUSTOMER]);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'   => $s->value,
            'label'   => $s->label(),
            'variant' => $s->badgeVariant(),
        ])->all();
    }
}
