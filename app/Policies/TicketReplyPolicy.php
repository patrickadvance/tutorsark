<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TicketReply;
use App\Permissions\TicketReplyPermissions;

class TicketReplyPolicy
{
    public function create(User $user): bool
    {
        return $user->hasPermissionTo(TicketReplyPermissions::REPLY_TICKETS->value);
    }

    public function delete(User $user, TicketReply $reply): bool
    {
        return $user->hasPermissionTo(TicketReplyPermissions::DELETE_REPLIES->value)
            || $reply->user_id === $user->id;
    }
}
