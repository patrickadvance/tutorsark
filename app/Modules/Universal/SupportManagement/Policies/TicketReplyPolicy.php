<?php

namespace App\Modules\Universal\SupportManagement\Policies;

use App\Models\User;
use App\Modules\Universal\SupportManagement\Models\TicketReply;
use App\Modules\Universal\SupportManagement\Permissions\TicketReplyPermissions;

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
