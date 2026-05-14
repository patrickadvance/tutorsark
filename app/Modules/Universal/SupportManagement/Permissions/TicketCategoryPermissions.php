<?php

namespace App\Modules\Universal\SupportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TicketCategoryPermissions: string implements ModelPermission
{
    case VIEW_TICKET_CATEGORIES   = 'ticket-categories.view';
    case CREATE_TICKET_CATEGORIES = 'ticket-categories.create';
    case EDIT_TICKET_CATEGORIES   = 'ticket-categories.edit';
    case DELETE_TICKET_CATEGORIES = 'ticket-categories.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TICKET_CATEGORIES   => 'View ticket categories',
            self::CREATE_TICKET_CATEGORIES => 'Create new ticket categories',
            self::EDIT_TICKET_CATEGORIES   => 'Edit ticket categories',
            self::DELETE_TICKET_CATEGORIES => 'Delete ticket categories',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_TICKET_CATEGORIES,
            self::CREATE_TICKET_CATEGORIES,
            self::EDIT_TICKET_CATEGORIES,
            self::DELETE_TICKET_CATEGORIES => null,
        };
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return true;
    }
}
