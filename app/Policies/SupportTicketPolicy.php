<?php

namespace App\Policies;

use App\Models\User;
use App\Enums\SupportTicketStatus;
use App\Models\SupportTicket;
use App\Permissions\SupportTicketPermissions;
use App\Permissions\TicketReplyPermissions;

class SupportTicketPolicy
{
    /**
     * School users can always list their own tickets.
     * Platform staff need VIEW_TICKETS permission to see the full queue.
     */
    public function viewAny(User $user): bool
    {
        if ($user->is_platform_staff) {
            return $user->hasPermissionTo(SupportTicketPermissions::VIEW_TICKETS->value);
        }

        return true;
    }

    /**
     * Platform staff with VIEW_TICKETS permission, or the submitter themselves.
     */
    public function view(User $user, SupportTicket $ticket): bool
    {
        if ($user->is_platform_staff) {
            return $user->hasPermissionTo(SupportTicketPermissions::VIEW_TICKETS->value);
        }

        return $ticket->submitter_id === $user->id;
    }

    /**
     * Any authenticated school user can open a support ticket.
     * Platform staff do not submit tickets.
     */
    public function create(User $user): bool
    {
        return ! $user->is_platform_staff;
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
