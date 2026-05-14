<?php

namespace App\Modules\Universal\SupportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum SupportTicketPermissions: string implements ModelPermission
{
    case VIEW_TICKETS   = 'support-tickets.view';
    case CREATE_TICKETS = 'support-tickets.create';
    case EDIT_TICKETS   = 'support-tickets.edit';
    case DELETE_TICKETS = 'support-tickets.delete';
    case ASSIGN_TICKETS = 'support-tickets.assign';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TICKETS   => 'View support tickets',
            self::CREATE_TICKETS => 'Create new support tickets',
            self::EDIT_TICKETS   => 'Edit and update support tickets',
            self::DELETE_TICKETS => 'Delete support tickets',
            self::ASSIGN_TICKETS => 'Assign tickets to agents',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_TICKETS,
            self::CREATE_TICKETS => ModuleEnum::SUPPORT_MANAGEMENT,
            self::EDIT_TICKETS,
            self::DELETE_TICKETS,
            self::ASSIGN_TICKETS => null,
        };
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            // Only platform staff can edit, delete, and assign tickets
            self::EDIT_TICKETS,
            self::DELETE_TICKETS,
            self::ASSIGN_TICKETS => true,
            // School users (admins, teachers, students, guardians) can view and create
            default => false,
        };
    }
}
