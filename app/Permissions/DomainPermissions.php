<?php

namespace App\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum DomainPermissions: string implements ModelPermission
{
    case VIEW_DOMAINS   = 'domains.view';
    case CREATE_DOMAINS = 'domains.create';
    case EDIT_DOMAINS   = 'domains.edit';
    case DELETE_DOMAINS = 'domains.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_DOMAINS   => 'View school domains',
            self::CREATE_DOMAINS => 'Create school domains',
            self::EDIT_DOMAINS   => 'Edit school domains',
            self::DELETE_DOMAINS => 'Delete school domains',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_DOMAINS,
            self::CREATE_DOMAINS,
            self::EDIT_DOMAINS,
            self::DELETE_DOMAINS => null,
        };
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => true,
        };
    }
}
