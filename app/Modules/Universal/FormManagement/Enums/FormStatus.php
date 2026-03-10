<?php

namespace App\Modules\Universal\FormManagement\Enums;

enum FormStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case PUBLISHED = 'published';
    case CLOSED = 'closed';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::ACTIVE => 'Active',
            self::PUBLISHED => 'Published',
            self::CLOSED => 'Closed',
            self::ARCHIVED => 'Archived',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'secondary',
            self::ACTIVE => 'default',
            self::PUBLISHED => 'default',
            self::CLOSED => 'destructive',
            self::ARCHIVED => 'outline',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::ACTIVE, self::PUBLISHED]);
    }
}
