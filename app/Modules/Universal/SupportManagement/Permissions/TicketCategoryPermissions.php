<?php

namespace App\Modules\Universal\SupportManagement\Permissions;

use App\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum TicketCategoryPermissions: string implements ModulePermission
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

    public function module(): ModuleEnum
    {
        return ModuleEnum::SUPPORT_MANAGEMENT;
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
