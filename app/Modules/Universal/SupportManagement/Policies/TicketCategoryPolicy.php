<?php

namespace App\Modules\Universal\SupportManagement\Policies;

use App\Models\User;
use App\Modules\Universal\SupportManagement\Models\TicketCategory;
use App\Modules\Universal\SupportManagement\Permissions\TicketCategoryPermissions;

class TicketCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(TicketCategoryPermissions::VIEW_TICKET_CATEGORIES->value);
    }

    public function view(User $user, TicketCategory $ticketCategory): bool
    {
        return $user->hasPermissionTo(TicketCategoryPermissions::VIEW_TICKET_CATEGORIES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(TicketCategoryPermissions::CREATE_TICKET_CATEGORIES->value);
    }

    public function update(User $user, TicketCategory $ticketCategory): bool
    {
        return $user->hasPermissionTo(TicketCategoryPermissions::EDIT_TICKET_CATEGORIES->value);
    }

    public function delete(User $user, TicketCategory $ticketCategory): bool
    {
        return $user->hasPermissionTo(TicketCategoryPermissions::DELETE_TICKET_CATEGORIES->value);
    }
}
