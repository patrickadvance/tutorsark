<?php

namespace App\Modules\School\AnnouncementManagement\Enums;

enum AnnouncementType: string
{
    case INFO    = 'info';
    case WARNING = 'warning';
    case URGENT  = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::INFO    => 'Info',
            self::WARNING => 'Warning',
            self::URGENT  => 'Urgent',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::INFO    => 'secondary',
            self::WARNING => 'outline',
            self::URGENT  => 'destructive',
        };
    }
}
