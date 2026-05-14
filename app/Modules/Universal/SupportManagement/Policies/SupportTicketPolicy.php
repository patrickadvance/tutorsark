<?php

namespace App\Modules\Universal\SupportManagement\Policies;

use App\Models\User;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketStatus;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use App\Modules\Universal\SupportManagement\Permissions\SupportTicketPermissions;
use App\Modules\Universal\SupportManagement\Permissions\TicketReplyPermissions;

class SupportTicketPolicy
{
    /** Any authenticated user can see the ticket list (controller filters to own tickets for non-staff). */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Staff with view permission OR the ticket submitter. */
    public function view(User $user, SupportTicket $ticket): bool
    {
        return $user->hasPermissionTo(SupportTicketPermissions::VIEW_TICKETS->value)
            || $ticket->submitter_id === $user->id;
    }

    /** Any authenticated user can open a support ticket. */
    public function create(User $user): bool
    {
        return true;
    }

    /** Only staff with edit permission can update status/priority/assignment. */
    public function update(User $user, SupportTicket $ticket): bool
    {
        return $user->hasPermissionTo(SupportTicketPermissions::EDIT_TICKETS->value);
    }

    /** Only the assigned agent OR the ticket submitter can reply — ticket must be assigned and not closed. */
    public function reply(User $user, SupportTicket $ticket): bool
    {
        if ($ticket->status === SupportTicketStatus::CLOSED || $ticket->assigned_to === null) {
            return false;
        }

        return ($ticket->assigned_to === $user->id && $user->hasPermissionTo(TicketReplyPermissions::REPLY_TICKETS->value))
            || $ticket->submitter_id === $user->id;
    }

    /** Only staff with delete permission can delete tickets. */
    public function delete(User $user, SupportTicket $ticket): bool
    {
        return $user->hasPermissionTo(SupportTicketPermissions::DELETE_TICKETS->value);
    }
}
